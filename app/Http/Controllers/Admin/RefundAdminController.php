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
use Spatie\Activitylog\Models\Activity;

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
        $refund->load(['user', 'refundable', 'reviewer', 'completer']);
        $title = 'Refund ' . $refund->referenceNumber();
        $history = Activity::where('subject_type', RefundRequest::class)->where('subject_id', $refund->id)->with('causer')->oldest('id')->get();

        return view('admin.refunds.show', compact('refund', 'title', 'history'));
    }

    public function approve(Request $request, RefundRequest $refund)
    {
        Gate::authorize('update finance/refunds');
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);

        return $this->run(fn () => RefundService::approve($refund, $request->user(), $data['note'] ?? null), 'Refund disetujui. Pesanan dibatalkan; lanjutkan transfer.');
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

    public function complete(Request $request, RefundRequest $refund)
    {
        Gate::authorize('update finance/refunds');
        $data = $request->validate([
            'transfer_reference' => ['required', 'string', 'max:255'],
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($refund->status !== 'approved' || ! $refund->hasBankDetails()) {
            return back()->with('error', 'Refund harus disetujui dan data rekening lengkap sebelum ditandai selesai.');
        }

        // Disk 'local' = privat; dibuka lewat route berotorisasi
        $path = $request->file('proof')->store('refund-proofs/' . $refund->id, 'local');

        return $this->run(fn () => RefundService::complete($refund, $request->user(), $data['transfer_reference'], $path), 'Refund ditandai selesai. Pembeli sudah dinotifikasi.');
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
