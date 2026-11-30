<?php

namespace App\Services;

use App\Models\JokiOrder;
use App\Models\JokiOrderEvent;
use App\Models\JokiViolation;
use App\Models\JokiViolationRule;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Support\Notify;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Indikator pelanggaran penjoki (keputusan owner 2026-11-27):
 * aturan diatur Superuser/Administrator; bila ambang tercapai → catatan pelanggaran + notifikasi ke kedua role.
 * Sistem TIDAK mem-ban otomatis; ban dilakukan manual oleh Superuser/Administrator.
 */
class JokiViolationMonitor
{
    // Jenis kejadian yang dihitung dari timeline order
    public static function kindOf(JokiOrderEvent $event): ?string
    {
        return match (true) {
            $event->type === 'release' => 'release',
            $event->type === 'rework' => 'rework',
            $event->to_status === 'disputed' => 'dispute',
            default => null,
        };
    }

    public static function events(string $kind, int $workerId, $since): Builder
    {
        $query = JokiOrderEvent::where('worker_id', $workerId)->where('created_at', '>=', $since);

        return match ($kind) {
            'dispute' => $query->where('to_status', 'disputed'),
            default => $query->where('type', $kind),
        };
    }

    public static function check(JokiOrderEvent $event): void
    {
        $kind = self::kindOf($event);
        if (! $kind || ! $event->worker_id) {
            return;
        }

        $worker = User::find($event->worker_id);
        if (! $worker) {
            return;
        }

        JokiViolationRule::where('is_active', true)->where('event_type', $kind)->get()
            ->each(function (JokiViolationRule $rule) use ($event, $worker, $kind) {
                $since = now()->subDays($rule->window_days);
                $count = self::events($kind, $worker->id, $since)->count();

                // Satu catatan per aturan per jendela waktu (tidak spam notifikasi)
                $alreadyFlagged = JokiViolation::where('user_id', $worker->id)->where('rule_id', $rule->id)
                    ->where('created_at', '>=', $since)->exists();

                if ($count < $rule->threshold || $alreadyFlagged) {
                    return;
                }

                $note = "{$rule->name}: {$count}x {$rule->eventLabel()} dalam {$rule->window_days} hari (ambang {$rule->threshold}).";
                $violation = JokiViolation::create([
                    'user_id' => $worker->id, 'rule_id' => $rule->id, 'joki_order_id' => $event->joki_order_id,
                    'source' => 'auto', 'note' => $note,
                ]);

                activity('pelanggaran')->performedOn($violation)->causedBy($worker)
                    ->withProperties(['rule' => $rule->name, 'count' => $count, 'order_id' => $event->joki_order_id])
                    ->log('indikasi pelanggaran penjoki');

                Notify::managers(new SystemNotification(
                    'joki_violation',
                    'Indikasi pelanggaran: ' . $worker->name,
                    $note . ' Tinjau dan putuskan apakah penjoki perlu di-ban.',
                    route('admin.joki-violations.index'),
                ));
            });
    }

    /**
     * Rekap indikator per penjoki untuk $days hari terakhir.
     * Termasuk ketepatan estimasi (gelombang 2): tepat vs lewat dari `estimated_finish_at`.
     */
    public static function stats(Collection $workers, int $days): Collection
    {
        $since = now()->subDays($days);
        $done = JokiOrder::whereIn('assigned_user_id', $workers->pluck('id'))
            ->where('status', 'completed')
            ->where('completed_at', '>=', $since)
            ->get(['assigned_user_id', 'completed_at', 'estimated_finish_at', 'paid_at', 'created_at']);

        return $workers->map(function (User $worker) use ($since, $done) {
            $orders = $done->where('assigned_user_id', $worker->id);
            $withEstimate = $orders->filter(fn (JokiOrder $order) => $order->estimated_finish_at !== null);
            $hours = $orders->map(function (JokiOrder $order) {
                $start = $order->paid_at ?? $order->created_at;

                return $start ? max(0, $order->completed_at->getTimestamp() - $start->getTimestamp()) / 3600 : null;
            })->filter(fn ($value) => $value !== null);

            return (object) [
                'user' => $worker,
                'active' => JokiOrder::where('assigned_user_id', $worker->id)
                    ->whereIn('status', ['assigned', 'in_progress', 'awaiting_confirmation', 'disputed'])->count(),
                'completed' => $orders->count(),
                'on_time' => $withEstimate->filter(fn (JokiOrder $order) => $order->completed_at <= $order->estimated_finish_at)->count(),
                'late' => $withEstimate->filter(fn (JokiOrder $order) => $order->completed_at > $order->estimated_finish_at)->count(),
                'avg_hours' => $hours->isEmpty() ? null : round($hours->avg(), 1),
                'released' => self::events('release', $worker->id, $since)->count(),
                'disputed' => self::events('dispute', $worker->id, $since)->count(),
                'rework' => self::events('rework', $worker->id, $since)->count(),
                'violations' => JokiViolation::where('user_id', $worker->id)->where('created_at', '>=', $since)->count(),
            ];
        });
    }
}
