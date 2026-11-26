<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JokiOrder;
use App\Models\User;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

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
            $query->where('assigned_user_id', $user->id);
        }
        if ($request->filled('status')) {
            $request->status === 'unassigned'
                ? $query->whereNull('assigned_user_id')->whereIn('status', ['queued', 'assigned', 'in_progress', 'disputed'])
                : $query->where('status', $request->status);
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

    // Rekap kinerja per penjoki (untuk admin): jumlah ditangani, selesai, dilepas & komplain
    private function workerStats()
    {
        $since = now()->subDays(JokiOrder::RELEASE_WINDOW_DAYS);

        return $this->assignableUsers()->map(function (User $worker) use ($since) {
            $events = \App\Models\JokiOrderEvent::where('created_at', '>=', $since);

            return (object) [
                'user' => $worker,
                'active' => JokiOrder::where('assigned_user_id', $worker->id)->whereIn('status', ['assigned', 'in_progress', 'awaiting_confirmation', 'disputed'])->count(),
                'completed' => JokiOrder::where('assigned_user_id', $worker->id)->where('status', 'completed')->where('completed_at', '>=', $since)->count(),
                'released' => (clone $events)->where('type', 'release')->where('user_id', $worker->id)->count(),
                // Komplain atas order yang saat ini dipegang penjoki tersebut
                'disputed' => (clone $events)->where('to_status', 'disputed')
                    ->whereHas('order', fn ($q) => $q->where('assigned_user_id', $worker->id))->count(),
            ];
        })->filter(fn ($s) => $s->active || $s->completed || $s->released || $s->disputed || $s->user->hasRole('Joki'))->values();
    }

    public function show(Request $request, JokiOrder $order)
    {
        Gate::authorize('read joki/orders');
        abort_unless($order->isWorkableBy($request->user()), 403);

        $order->load(['user', 'assignee', 'events.user']);
        $title = 'Order Joki ' . $order->order_number;
        $workers = $order->isManagedBy($request->user()) ? $this->assignableUsers() : collect();

        return view('admin.joki-orders.show', compact('order', 'title', 'workers'));
    }

    public function assign(Request $request, JokiOrder $order)
    {
        $this->authorizeManage();
        $data = $request->validate(['assigned_user_id' => ['required', 'integer']]);

        $worker = $this->assignableUsers()->firstWhere('id', (int) $data['assigned_user_id']);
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
            'note' => ['required', 'string', 'max:1000'],
            'attachment' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($order->status !== 'in_progress') {
            return back()->with('error', 'Progres hanya bisa dicatat saat order sedang dikerjakan.');
        }

        $path = $this->storeAttachment($request, $order);

        return $this->run(fn () => $order->transition('in_progress', $request->user(), $data['note'], [], 'progress', $path), 'Progres dicatat.');
    }

    // Kirim bukti selesai → menunggu konfirmasi pembeli (auto-selesai setelah AUTO_COMPLETE_DAYS hari)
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

        return $this->run(fn () => $order->transition('awaiting_confirmation', $request->user(), $data['note'], ['dispute_reason' => null], 'status', $path), 'Bukti terkirim. Menunggu konfirmasi pembeli.');
    }

    // Admin: kerjakan ulang (dari menunggu konfirmasi/komplain)
    public function rework(Request $request, JokiOrder $order)
    {
        $this->authorizeManage();
        $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);

        if (! in_array($order->status, ['awaiting_confirmation', 'disputed'], true)) {
            return back()->with('error', 'Kerjakan ulang hanya dari status Menunggu Konfirmasi atau Komplain.');
        }

        return $this->run(fn () => $order->transition('in_progress', $request->user(), 'Dikerjakan ulang: ' . $data['note']), 'Order dikembalikan ke pengerjaan.');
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

        return $this->run(fn () => $order->cancelByAdmin($request->user(), $data['reason']), 'Order dibatalkan. Lakukan refund lalu konfirmasi di bawah.');
    }

    public function refund(Request $request, JokiOrder $order)
    {
        $this->authorizeManage();
        $data = $request->validate([
            'refund_amount' => ['required', 'integer', 'min:1'],
            'refund_reference' => ['required', 'string', 'max:255'],
        ]);

        return $this->run(fn () => $order->confirmRefund($request->user(), (int) $data['refund_amount'], $data['refund_reference']), 'Refund dicatat.');
    }

    // Yang bisa ditugaskan: role Joki, Administrator, Superuser (owner tunggal bisa mengerjakan sendiri)
    private function assignableUsers()
    {
        return User::role(['Joki', 'Administrator', 'Superuser'])->where('status', 'active')->orderBy('name')->get(['id', 'name', 'email']);
    }

    private function storeAttachment(Request $request, JokiOrder $order): ?string
    {
        // Disk 'local' = storage/app (tidak bisa diakses publik); diunduh lewat route berotorisasi
        return $request->hasFile('attachment') ? $request->file('attachment')->store('joki-proofs/' . $order->id, 'local') : null;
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
