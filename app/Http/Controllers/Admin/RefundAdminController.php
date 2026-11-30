<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\RefundController;
use App\Models\JokiOrder;
use App\Models\RefundRequest;
use App\Models\Transaction;
use App\Services\RefundService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Throwable;

/**
 * Pengelolaan refund (Superuser/Administrator): tinjau, setujui/tolak, transfer + bukti.
 */
class RefundAdminController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('read finance/refunds');
        $title = 'Refund';

        $query = RefundRequest::with(['user', 'refundable']);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('kind')) {
            $query->where('refundable_type', $request->kind === 'joki' ? JokiOrder::class : Transaction::class);
        }
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($w) use ($q) {
                $w->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
                    ->orWhereHasMorph('refundable', [JokiOrder::class], fn ($o) => $o->where('order_number', 'like', "%{$q}%"))
                    ->orWhereHasMorph('refundable', [Transaction::class], fn ($t) => $t->where('transaction_id', 'like', "%{$q}%"));
            });
        }

        // "Lewat batas" dihitung di PHP (SLA bergantung pada beberapa kolom), lalu dipaginasi
        if ($request->boolean('overdue')) {
            $ids = (clone $query)->whereIn('status', RefundRequest::OPEN)->get()->filter->isOverdue()->pluck('id');
            $query->whereIn('id', $ids);
        }

        $refunds = $query->latest('id')->paginate(20)->withQueryString();
        $counts = RefundRequest::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.refunds.index', compact('refunds', 'title', 'counts'));
    }

    public function show(RefundRequest $refund)
    {
        Gate::authorize('read finance/refunds');
        $refund->load(['user', 'refundable', 'reviewer', 'completer', 'claimer']);
        $title = 'Refund ' . $refund->referenceNumber();
        $history = Activity::where('subject_type', RefundRequest::class)->where('subject_id', $refund->id)->with('causer')->oldest('id')->get();

        return view('admin.refunds.show', compact('refund', 'title', 'history'));
    }

    public function approve(Request $request, RefundRequest $refund)
    {
        Gate::authorize('update finance/refunds');
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
            'store_fault' => ['sometimes', 'boolean'],
        ]);

        return $this->run(fn () => RefundService::approve($refund, $request->user(), $data['note'] ?? null, $request->boolean('store_fault')), 'Refund disetujui. Pesanan dibatalkan; lanjutkan transfer.');
    }

    public function reject(Request $request, RefundRequest $refund)
    {
        Gate::authorize('update finance/refunds');
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']]);

        return $this->run(fn () => RefundService::reject($refund, $request->user(), $data['reason']), 'Pengajuan refund ditolak.');
    }

    // Admin mengisi rekening atas nama customer (mis. dikirim lewat WhatsApp)
    public function updateBank(Request $request, RefundRequest $refund)
    {
        Gate::authorize('update finance/refunds');
        $data = $request->validate(RefundController::BANK_RULES, RefundController::BANK_MESSAGES);

        return $this->run(fn () => RefundService::updateBank($refund, $data, $request->user()), 'Data rekening disimpan.');
    }

    public function initiate(Request $request, Transaction $transaction)
    {
        Gate::authorize('update finance/refunds');
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']]);

        try {
            $refund = RefundService::adminInitiated($transaction, $request->user(), $data['reason']);
        } catch (DomainException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['url' => route('admin.refunds.show', $refund)]);
        }

        return redirect()->route('admin.refunds.show', $refund)->with('success', 'Pengajuan refund oleh admin diproses.');
    }

    public function claim(Request $request, RefundRequest $refund)
    {
        Gate::authorize('update finance/refunds');

        return $this->run(fn () => RefundService::claim($refund, $request->user()), 'Tugas transfer diambil.');
    }

    public function release(Request $request, RefundRequest $refund)
    {
        Gate::authorize('update finance/refunds');

        return $this->run(fn () => RefundService::release($refund, $request->user()), 'Tugas transfer dilepas.');
    }

    public function secure(Request $request, RefundRequest $refund)
    {
        Gate::authorize('update finance/refunds');
        $data = $request->validate([
            'password_changed' => ['accepted'],
            'email_changed' => ['accepted'],
            'recovery_checked' => ['accepted'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        return $this->run(fn () => RefundService::secure($refund, $request->user(), $data['note'] ?? null), 'Akun diamankan dan kembali ke katalog.');
    }

    public function complete(Request $request, RefundRequest $refund)
    {
        Gate::authorize('update finance/refunds');
        $data = $request->validate([
            'transfer_reference' => ['required', 'string', 'max:255'],
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $path = $request->file('proof')->store('refund-proofs/' . $refund->id, 'local');
        if ($path === false) {
            return back()->with('error', 'Bukti transfer gagal disimpan.');
        }

        return $this->run(function () use ($refund, $request, $data, $path) {
            try {
                RefundService::complete($refund, $request->user(), $data['transfer_reference'], $path);
            } catch (Throwable $e) {
                Storage::disk('local')->delete($path);
                throw $e;
            }
        }, 'Refund ditandai selesai. Pembeli sudah dinotifikasi.');
    }

    private function run(callable $action, string $message)
    {
        try {
            $action();
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }
}
