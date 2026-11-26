<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\Activitylog\Models\Activity;

/**
 * Riwayat log aktivitas seluruh sistem dengan filter kombinasi.
 * Keputusan owner 2026-11-27: hanya Superuser & Administrator ('read konfigurasi/activity-log').
 */
class ActivityLogController extends Controller
{
    // Kunci properti yang tidak boleh ditampilkan walau tidak sengaja tercatat
    private const SENSITIVE = ['password', 'token', 'secret', 'credential', 'kredensial', 'account_number', 'api_key', 'otp'];

    public function index(Request $request)
    {
        Gate::authorize('read konfigurasi/activity-log');
        $title = 'Log Aktivitas';

        $filters = $request->validate([
            'log_name' => ['nullable', 'string', 'max:100'],
            'causer_id' => ['nullable', 'integer'],
            'subject_type' => ['nullable', 'string', 'max:255'],
            'subject_id' => ['nullable', 'integer'],
            'event' => ['nullable', 'string', 'max:50'],
            'q' => ['nullable', 'string', 'max:200'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'system_only' => ['nullable', 'boolean'],
        ]);

        $query = Activity::with(['causer', 'subject'])
            ->when($filters['log_name'] ?? null, fn ($q, $v) => $q->where('log_name', $v))
            ->when($filters['causer_id'] ?? null, fn ($q, $v) => $q->where('causer_type', User::class)->where('causer_id', $v))
            ->when($request->boolean('system_only'), fn ($q) => $q->whereNull('causer_id'))
            ->when($filters['subject_type'] ?? null, fn ($q, $v) => $q->where('subject_type', $v))
            ->when($filters['subject_id'] ?? null, fn ($q, $v) => $q->where('subject_id', $v))
            ->when($filters['event'] ?? null, fn ($q, $v) => $q->where('event', $v))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('description', 'like', "%{$v}%")->orWhere('properties', 'like', "%{$v}%")))
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v));

        $activities = $query->latest('id')->paginate(30)->withQueryString();
        $activities->getCollection()->transform(function (Activity $a) {
            $a->safe_properties = $this->redact($a->properties?->toArray() ?? []);
            return $a;
        });

        $options = [
            'log_names' => Activity::query()->whereNotNull('log_name')->distinct()->orderBy('log_name')->pluck('log_name'),
            'subject_types' => Activity::query()->whereNotNull('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type'),
            'events' => Activity::query()->whereNotNull('event')->distinct()->orderBy('event')->pluck('event'),
            'causers' => User::whereIn('id', Activity::query()->where('causer_type', User::class)->distinct()->pluck('causer_id'))
                ->orderBy('name')->get(['id', 'name', 'email']),
        ];

        return view('konfigurasi.activity-log.index', compact('title', 'activities', 'options'));
    }

    private function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && \Illuminate\Support\Str::contains(strtolower($key), self::SENSITIVE)) {
                $data[$key] = '[disembunyikan]';
            } elseif (is_array($value)) {
                $data[$key] = $this->redact($value);
            }
        }

        return $data;
    }
}
