<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JokiOrder;
use App\Models\JokiViolation;
use App\Models\JokiViolationRule;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Services\JokiViolationMonitor;
use App\Support\Notify;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Keputusan owner 2026-11-27: indikator kinerja & pelanggaran penjoki, aturan bisa diatur,
 * ban manual — semuanya hanya Superuser & Administrator. Belum ada denda/potongan komisi.
 */
class JokiViolationController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('read joki/violations');
        $title = 'Pelanggaran Penjoki';
        $days = (int) $request->integer('days', 30) ?: 30;

        $workers = User::role('Joki')->orderBy('name')->get();
        $stats = JokiViolationMonitor::stats($workers, $days);
        $rules = JokiViolationRule::orderBy('id')->get();

        $violations = JokiViolation::with(['user', 'rule', 'order', 'creator'])
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->integer('user_id')))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.joki-violations.index', compact('title', 'days', 'stats', 'rules', 'violations', 'workers'));
    }

    public function storeRule(Request $request)
    {
        Gate::authorize('update joki/violations');
        JokiViolationRule::create($this->validateRule($request) + ['is_active' => true]);

        return back()->with('success', 'Aturan pelanggaran ditambahkan.');
    }

    public function updateRule(Request $request, JokiViolationRule $rule)
    {
        Gate::authorize('update joki/violations');
        $rule->update($this->validateRule($request) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Aturan diperbarui.');
    }

    public function destroyRule(JokiViolationRule $rule)
    {
        Gate::authorize('update joki/violations');
        $rule->delete(); // catatan pelanggaran lama tetap ada (rule_id → null)

        return back()->with('success', 'Aturan dihapus.');
    }

    // Catatan pelanggaran manual (mis. hasil kerja asal-asalan, bersikap tidak sopan)
    public function storeViolation(Request $request)
    {
        Gate::authorize('update joki/violations');
        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'order_number' => ['nullable', 'string', 'max:50'],
            'note' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $worker = User::role('Joki')->findOrFail($data['user_id']);
        $orderId = null;
        if (! empty($data['order_number'])) {
            $orderId = JokiOrder::where('order_number', $data['order_number'])->value('id');
            if (! $orderId) {
                return back()->withInput()->with('error', 'Nomor order tidak ditemukan.');
            }
        }

        $violation = JokiViolation::create([
            'user_id' => $worker->id, 'joki_order_id' => $orderId, 'source' => 'manual',
            'note' => $data['note'], 'created_by' => $request->user()->id,
        ]);
        activity('pelanggaran')->performedOn($violation)->causedBy($request->user())
            ->withProperties(['worker_id' => $worker->id, 'order_id' => $orderId])->log('pelanggaran dicatat manual');

        Notify::managers(new SystemNotification('joki_violation', 'Pelanggaran dicatat: ' . $worker->name,
            $request->user()->name . ' mencatat pelanggaran: ' . $data['note'], route('admin.joki-violations.index')), $request->user());

        return back()->with('success', 'Pelanggaran dicatat.');
    }

    public function ban(Request $request, User $user)
    {
        Gate::authorize('update joki/violations');
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']]);

        if (! $user->isBannableWorker()) {
            return back()->with('error', 'Hanya akun dengan role Joki (bukan Superuser/Administrator) yang bisa di-ban.');
        }
        if ($user->isJokiBanned()) {
            return back()->with('error', $user->name . ' sudah di-ban.');
        }

        $released = 0;
        DB::transaction(function () use ($user, $request, $data, &$released) {
            $user->forceFill(['joki_banned_at' => now(), 'joki_banned_reason' => $data['reason'], 'joki_banned_by' => $request->user()->id])->save();

            // Order yang belum dikirim buktinya dikembalikan ke antrean agar ditugaskan ulang
            JokiOrder::where('assigned_user_id', $user->id)->whereIn('status', ['assigned', 'in_progress'])->get()
                ->each(function (JokiOrder $order) use ($request, &$released) {
                    try {
                        $order->transition('queued', $request->user(), 'Penjoki dinonaktifkan admin; order dikembalikan ke antrean.', ['assigned_user_id' => null], 'unassign');
                        $released++;
                    } catch (DomainException) {
                        // status berubah bersamaan → biarkan, admin bisa menangani manual
                    }
                });
        });

        activity('pelanggaran')->performedOn($user)->causedBy($request->user())
            ->withProperties(['reason' => $data['reason'], 'orders_returned' => $released])->log('penjoki di-ban');
        Notify::managers(new SystemNotification('joki_ban', 'Penjoki di-ban: ' . $user->name,
            $request->user()->name . " mem-ban {$user->name}. {$released} order dikembalikan ke antrean. Alasan: {$data['reason']}",
            route('admin.joki-violations.index')), $request->user());

        return back()->with('success', "{$user->name} di-ban. {$released} order aktif dikembalikan ke antrean.");
    }

    public function unban(Request $request, User $user)
    {
        Gate::authorize('update joki/violations');
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);

        if (! $user->isJokiBanned()) {
            return back()->with('error', $user->name . ' tidak sedang di-ban.');
        }

        $user->forceFill(['joki_banned_at' => null, 'joki_banned_reason' => null, 'joki_banned_by' => null])->save();
        activity('pelanggaran')->performedOn($user)->causedBy($request->user())
            ->withProperties(['reason' => $data['reason']])->log('ban penjoki dicabut');

        return back()->with('success', 'Ban ' . $user->name . ' dicabut.');
    }

    private function validateRule(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'event_type' => ['required', Rule::in(array_keys(JokiViolationRule::EVENT_TYPES))],
            'threshold' => ['required', 'integer', 'min:1', 'max:100'],
            'window_days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);
    }
}
