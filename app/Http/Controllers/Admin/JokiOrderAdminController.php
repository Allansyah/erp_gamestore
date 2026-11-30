<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JokiOrder;
use App\Models\User;
use App\Services\JokiViolationMonitor;
use App\Services\RefundService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Phase 3 — sisi admin & penjoki (JOK-03/04/05).
 * Admin ('update joki/orders'): semua order, tugaskan, tutup, batalkan, refund.
 * Penjoki ('read joki/orders'): hanya order yang ditugaskan kepadanya; mulai, progres, kirim bukti.
 */
class JokiOrderAdminController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('read joki/orders');
        $user = $request->user();
        $title = 'Order Joki';

        $query = JokiOrder::with(['user', 'assignee'])->where('payment_status', '!=', 'pending');

        if (! $user->can('update joki/orders')) {
            // Penjoki yang di-ban tidak melihat order apa pun
            $user->isJokiBanned() ? $query->whereRaw('1 = 0') : $query->where('assigned_user_id', $user->id);
        }
        if ($user->can('update joki/orders') && $request->filled('assignee')) {
            $query->where('assigned_user_id', $request->integer('assignee'));
        }
        if ($request->filled('status')) {
            match ($request->status) {
                'active' => $query->whereIn('status', JokiOrder::ACTIVE_ASSIGNMENT_STATUSES),
                'unassigned' => $query->where('payment_status', 'paid')->whereNull('assigned_user_id')
                    ->whereIn('status', ['queued', 'assigned', 'in_progress', 'disputed']),
                'overdue' => $query->overdueEstimate(),
                default => $query->where('status', $request->status),
            };
        }

        $orders = $query->latest('id')->paginate(20)->withQueryString();
        $workerStats = $user->can('update joki/orders') ? $this->workerStats() : collect();

        return view('admin.joki-orders.index', compact('orders', 'title', 'workerStats'));
    }

    // Penjoki melepas order yang ditugaskan kepadanya (alasan wajib) → kembali ke antrean admin.
    // Tercatat di timeline + activity log dan dihitung di rekap kinerja penjoki.
    public function release(Request $request, JokiOrder $order)
    {
        $this->authorizeWork($order, $request);
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']]);

        if ($order->assigned_user_id !== $request->user()->id) {
            return back()->with('error', 'Hanya penjoki yang ditugaskan yang bisa melepas order ini. Admin memakai "Ganti Penjoki".');
        }
        if (! in_array($order->status, ['assigned', 'in_progress'], true)) {
            return back()->with('error', 'Order hanya bisa dilepas saat Sudah Ditugaskan atau Sedang Dikerjakan.');
        }

        $note = 'Dilepas oleh penjoki ' . $request->user()->name . ': ' . $data['reason'];

        try {
            $order->transition('queued', $request->user(), $note, ['assigned_user_id' => null], 'release');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.joki-orders.index')->with('success', 'Order dilepas dan dikembalikan ke antrean admin.');
    }

    // Rekap kinerja per penjoki (untuk admin): dihitung dari penjoki yang memegang order saat kejadian
    private function workerStats()
    {
        return JokiViolationMonitor::stats($this->assignableUsers(), JokiOrder::RELEASE_WINDOW_DAYS)
            ->filter(fn ($s) => $s->active || $s->completed || $s->released || $s->disputed || $s->user->hasRole('Joki'))->values();
    }

    public function show(Request $request, JokiOrder $order)
    {
        Gate::authorize('read joki/orders');
        abort_unless($order->isWorkableBy($request->user()), 403);

        $order->load(['user', 'assignee', 'events.user']);
        $title = 'Order Joki ' . $order->order_number;
        $workers = $order->isManagedBy($request->user()) ? $this->assignableUsers() : collect();
        $refund = $order->isManagedBy($request->user()) ? $order->refundRequests()->first() : null;
        $workerLoads = $workers->isEmpty() ? collect() : JokiOrder::query()
            ->whereIn('assigned_user_id', $workers->modelKeys())
            ->where('payment_status', 'paid')
            ->whereIn('status', JokiOrder::ACTIVE_ASSIGNMENT_STATUSES)
            ->whereKeyNot($order->id)
            ->groupBy('assigned_user_id')->selectRaw('assigned_user_id, count(*) as total')
            ->pluck('total', 'assigned_user_id');

        return view('admin.joki-orders.show', compact('order', 'title', 'workers', 'workerLoads', 'refund'));
    }

    public function assign(Request $request, JokiOrder $order)
    {
        $this->authorizeManage();
        $data = $request->validate(['assigned_user_id' => ['required', 'integer']]);

        return DB::transaction(function () use ($data, $order, $request) {
            $worker = $this->assignableUserQuery()->whereKey($data['assigned_user_id'])->lockForUpdate()->first();
            if (! $worker) {
                return back()->with('error', 'User tersebut tidak bisa ditugaskan mengerjakan joki.');
            }
            if ($order->assigned_user_id === $worker->id) {
                return back()->with('error', 'Order sudah ditugaskan ke ' . $worker->name . '.');
            }

            // Antrean → assigned; bila sudah berjalan, status tetap (hanya ganti penjoki)
            $to = $order->status === 'queued' ? 'assigned' : $order->status;
            $note = 'Ditugaskan ke ' . $worker->name . ($order->assignee ? ' (sebelumnya ' . $order->assignee->name . ')' : '') . '.';

            return $this->run(fn () => $order->transition($to, $request->user(), $note, ['assigned_user_id' => $worker->id], 'assign'), 'Penjoki ditugaskan.');
        });
    }

    public function updateEstimate(Request $request, JokiOrder $order)
    {
        $this->authorizeManage();
        $data = $request->validate([
            'estimated_start_at' => ['bail', 'nullable', 'date_format:Y-m-d\TH:i'],
            'estimated_finish_at' => ['bail', 'required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'estimate_reason' => ['required', 'string', 'max:500'],
        ]);

        return $this->run(function () use ($order, $request, $data) {
            DB::transaction(function () use ($order, $request, $data) {
                $fresh = JokiOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
                if (! $fresh->canUpdateEstimate() || RefundService::openFor($fresh, lock: true)) {
                    throw new DomainException('Estimasi hanya dapat diubah untuk pesanan lunas yang sedang menunggu atau dikerjakan.');
                }

                $start = $fresh->status === 'in_progress' ? $fresh->estimated_start_at
                    : (isset($data['estimated_start_at']) ? \Illuminate\Support\Carbon::parse($data['estimated_start_at']) : null);
                $finish = \Illuminate\Support\Carbon::parse($data['estimated_finish_at']);
                if ($fresh->status !== 'in_progress' && (! $start || $start->isPast())) {
                    throw new DomainException('Masukkan perkiraan waktu mulai yang belum lewat.');
                }
                if ($start && $finish->lte($start)) {
                    throw new DomainException('Perkiraan selesai harus setelah perkiraan mulai.');
                }

                $fresh->estimated_start_at = $start;
                $fresh->estimated_finish_at = $finish;
                if (! $fresh->isDirty()) {
                    throw new DomainException('Perkiraan mulai dan selesai belum berubah.');
                }
                $fresh->save();
                $event = $fresh->events()->create([
                    'user_id' => $request->user()->id,
                    'worker_id' => $fresh->assigned_user_id,
                    'type' => 'estimate',
                    'note' => 'Perkiraan mulai: '.($start?->format('d/m/Y H:i') ?? '−')
                        .'. Perkiraan selesai: '.$finish->format('d/m/Y H:i').' ('.config('app.timezone').'). '.$data['estimate_reason'],
                ]);

                DB::afterCommit(fn () => \App\Services\OrderNotifier::jokiEvent($fresh, $event));
            });
        }, 'Estimasi pesanan disimpan.');
    }

    public function start(Request $request, JokiOrder $order)
    {
        $this->authorizeWork($order, $request);

        if ($order->status !== 'assigned') {
            return back()->with('error', 'Order hanya bisa mulai dikerjakan dari status Sudah Ditugaskan.');
        }

        return $this->run(fn () => $order->transition('in_progress', $request->user(), 'Mulai dikerjakan.'), 'Order mulai dikerjakan.');
    }

    public function progress(Request $request, JokiOrder $order)
    {
        $this->authorizeWork($order, $request);
        $data = $request->validate([
            'note' => ['required', 'string', 'max:900'],
            'progress_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'attachment' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($order->status !== 'in_progress') {
            return back()->with('error', 'Progres hanya bisa dicatat saat order sedang dikerjakan.');
        }

        $path = $this->storeAttachment($request, $order);
        $changes = [];
        $note = $data['note'];

        if (isset($data['progress_percent'])) {
            $changes['progress_percent'] = (int) $data['progress_percent'];
            $note = 'Progres '.$changes['progress_percent'].'%: '.$note;
        }

        return $this->run(fn () => $order->transition('in_progress', $request->user(), $note, $changes, 'progress', $path), 'Progres dicatat.', $path);
    }

    // Kirim bukti selesai → menunggu konfirmasi pembeli (auto-selesai setelah batas konfirmasi toko)
    public function submit(Request $request, JokiOrder $order)
    {
        $this->authorizeWork($order, $request);
        $data = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
            'attachment' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($order->status !== 'in_progress') {
            return back()->with('error', 'Bukti selesai hanya bisa dikirim saat order sedang dikerjakan.');
        }

        $path = $this->storeAttachment($request, $order);

        return $this->run(fn () => $order->transition('awaiting_confirmation', $request->user(), $data['note'], ['dispute_reason' => null, 'progress_percent' => 100], 'status', $path), 'Bukti terkirim. Menunggu konfirmasi pembeli.', $path);
    }

    // Admin: kerjakan ulang (dari menunggu konfirmasi/komplain)
    public function rework(Request $request, JokiOrder $order)
    {
        $this->authorizeManage();
        $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);

        if (! in_array($order->status, ['awaiting_confirmation', 'disputed'], true)) {
            return back()->with('error', 'Kerjakan ulang hanya dari status Menunggu Konfirmasi atau Komplain.');
        }

        // type 'rework' dihitung sebagai indikator kinerja penjoki
        return $this->run(fn () => $order->transition('in_progress', $request->user(), 'Dikerjakan ulang: ' . $data['note'], [], 'rework'), 'Order dikembalikan ke pengerjaan.');
    }

    // Admin: tutup order (mis. komplain ditolak setelah ditinjau)
    public function complete(Request $request, JokiOrder $order)
    {
        $this->authorizeManage();
        $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);

        if (! in_array($order->status, ['awaiting_confirmation', 'disputed'], true)) {
            return back()->with('error', 'Order hanya bisa ditutup dari status Menunggu Konfirmasi atau Komplain.');
        }

        return $this->run(fn () => $order->transition('completed', $request->user(), 'Ditutup admin: ' . $data['note']), 'Order ditutup sebagai selesai.');
    }

    // Keputusan owner: setelah dibayar, hanya admin yang bisa membatalkan → refund manual
    public function cancel(Request $request, JokiOrder $order)
    {
        $this->authorizeManage();
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        if ($order->status === 'waiting_payment') {
            return back()->with('error', 'Order belum dibayar; akan kedaluwarsa otomatis.');
        }

        // Order yang sudah dibayar → pengajuan refund 'disetujui' dibuat otomatis (100%, keputusan owner);
        // transfer diproses di menu Finance > Refund setelah rekening pembeli lengkap.
        return $this->run(fn () => RefundService::adminInitiated($order, $request->user(), $data['reason']),
            'Order dibatalkan. Refund 100% diproses di menu Finance › Refund.');
    }

    // Yang bisa ditugaskan: role Joki, Administrator, Superuser (owner tunggal bisa mengerjakan sendiri); penjoki yang di-ban dikecualikan
    private function assignableUsers()
    {
        return $this->assignableUserQuery()->orderBy('name')->get(['id', 'name', 'email']);
    }

    private function assignableUserQuery(): Builder
    {
        return User::whereHas('roles', fn ($roles) => $roles->whereIn('name', ['Joki', 'Administrator', 'Superuser']))
            ->active()->whereNull('joki_banned_at');
    }

    private function storeAttachment(Request $request, JokiOrder $order): ?string
    {
        // Disk 'local' = storage/app (tidak bisa diakses publik); diunduh lewat route berotorisasi
        return $request->hasFile('attachment') ? $request->file('attachment')->store('joki-proofs/' . $order->id, 'local') : null;
    }

    private function run(callable $action, string $message, ?string $attachment = null)
    {
        try {
            $action();
        } catch (DomainException $e) {
            if ($attachment) {
                Storage::disk('local')->delete($attachment);
            }

            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    private function authorizeManage(): void
    {
        Gate::authorize('update joki/orders');
    }

    private function authorizeWork(JokiOrder $order, Request $request): void
    {
        Gate::authorize('read joki/orders');
        abort_unless($order->isWorkableBy($request->user()), 403);
    }
}
