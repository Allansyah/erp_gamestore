<?php

namespace App\Support;

use App\Models\JokiOrder;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StoreSettings
{
    private const CACHE_KEY = 'store_settings';

    private const SNAPSHOT_KEYS = [
        'account_complaint_days',
        'joki_refund_started_percent',
        'refund_review_hours',
        'refund_transfer_hours',
    ];

    public static function definitions(): array
    {
        return [
            'contact.whatsapp' => ['type' => 'string', 'rules' => ['required', 'string', 'regex:/^[0-9]{10,15}$/D'], 'default' => config('store.whatsapp')],
            'contact.email' => ['type' => 'string', 'rules' => ['nullable', 'string', 'email', 'max:255'], 'default' => config('store.email')],
            'contact.chat_hours' => ['type' => 'string', 'rules' => ['required', 'string', 'max:40'], 'default' => config('store.chat_hours')],
            'rules.account_complaint_days' => self::integer(1, 14, config('store.account_complaint_days')),
            'rules.joki_refund_started_percent' => self::integer(0, 100, config('store.joki_refund_started_percent')),
            'rules.refund_review_hours' => self::integer(1, 72, config('store.refund_review_hours')),
            'rules.refund_transfer_hours' => self::integer(24, 168, config('store.refund_transfer_hours')),
            'rules.joki_auto_complete_days' => self::integer(1, 14, JokiOrder::AUTO_COMPLETE_DAYS),
            'orders.akun_paused' => ['type' => 'bool', 'rules' => ['required', 'boolean'], 'default' => false],
            'orders.joki_paused' => ['type' => 'bool', 'rules' => ['required', 'boolean'], 'default' => false],
            'banner.enabled' => ['type' => 'bool', 'rules' => ['required', 'boolean'], 'default' => false],
            'banner.text' => ['type' => 'string', 'rules' => ['nullable', 'string', 'max:200'], 'default' => ''],
            'maintenance.until' => ['type' => 'datetime', 'rules' => ['nullable', 'date', function ($attribute, $value, $fail) {
                if (Carbon::parse($value)->gt(now()->addHour())) {
                    $fail('Perawatan hanya boleh berlangsung hingga 60 menit dari sekarang.');
                }
            }], 'default' => null],
            'payments.enabled_channels' => [
                'type' => 'array', 'rules' => ['required', 'array', 'list', 'min:1'],
                'default' => array_keys(config('xendit.channels', [])),
            ],
        ];
    }

    public static function get(string $key): mixed
    {
        return self::all()[$key] ?? null;
    }

    public static function all(): array
    {
        $defaults = array_map(fn (array $definition) => $definition['default'], self::definitions());
        $stored = Cache::remember(self::CACHE_KEY, 600, fn () => DB::table('settings')->pluck('value', 'key')
            ->map(fn (string $value) => json_decode($value, true, flags: JSON_THROW_ON_ERROR))->all());

        return array_replace($defaults, array_intersect_key($stored, $defaults));
    }

    public static function set(array $values, User $actor): void
    {
        $definitions = self::definitions();
        $rules = [];
        foreach ($values as $key => $value) {
            if (! isset($definitions[$key])) {
                throw ValidationException::withMessages(['settings' => 'Pengaturan tidak dikenal.']);
            }
            $rules[$key] = ['bail', ...$definitions[$key]['rules']];
        }
        if (isset($rules['payments.enabled_channels'])) {
            $rules['payments.enabled_channels.*'] = ['bail', 'required', 'string', 'distinct:strict',
                Rule::in($definitions['payments.enabled_channels']['default'])];
        }
        Validator::make(Arr::undot($values), $rules, [
            'payments.enabled_channels.required' => 'Aktifkan minimal satu kanal pembayaran.',
            'payments.enabled_channels.*.in' => 'Kanal pembayaran tidak tersedia.',
        ])->validate();

        ksort($values);
        DB::transaction(function () use ($values, $definitions, $actor) {
            $stored = DB::table('settings')->whereIn('key', array_keys($values))->orderBy('key')
                ->lockForUpdate()->pluck('value', 'key');
            $old = $new = $rows = [];
            $now = now();
            foreach ($values as $key => $value) {
                $definition = $definitions[$key];
                $value = match ($definition['type']) {
                    'int' => (int) $value,
                    'bool' => (bool) $value,
                    'datetime' => $value === null ? null : Carbon::parse($value)->toIso8601String(),
                    'array' => array_values(array_intersect($definition['default'], $value)),
                    default => $key === 'banner.text' ? ($value ?? '') : $value,
                };
                $previous = $stored->has($key) ? json_decode($stored[$key], true, flags: JSON_THROW_ON_ERROR) : $definition['default'];
                if ($previous !== $value) {
                    $old[$key] = $previous;
                    $new[$key] = $value;
                }
                if ($previous !== $value || ! $stored->has($key)) {
                    $rows[] = [
                        'key' => $key, 'value' => json_encode($value, JSON_THROW_ON_ERROR), 'updated_by' => $actor->id,
                        'created_at' => $now, 'updated_at' => $now,
                    ];
                }
            }

            if ($rows !== []) {
                DB::table('settings')->upsert($rows, ['key'], ['value', 'updated_by', 'updated_at']);
                DB::afterCommit(fn () => Cache::forget(self::CACHE_KEY));
            }
            if ($new !== []) {
                activity('setting')->causedBy($actor)->event('updated')
                    ->withProperties(['old' => $old, 'attributes' => $new])->log('Pengaturan toko diperbarui');
            }
        }, 3);
    }

    public static function enabledChannels(): array
    {
        return array_intersect_key(config('xendit.channels', []), array_flip(self::get('payments.enabled_channels')));
    }

    public static function policySnapshot(): array
    {
        $settings = self::all();
        $snapshot = [];
        foreach (self::SNAPSHOT_KEYS as $key) {
            $snapshot[$key] = (int) $settings['rules.' . $key];
        }

        return $snapshot;
    }

    public static function orderRule(Transaction|JokiOrder|null $order, string $key): int
    {
        return (int) ($order?->policy_snapshot[$key] ?? self::get('rules.' . $key));
    }

    private static function integer(int $min, int $max, int $default): array
    {
        return [
            'type' => 'int', 'min' => $min, 'max' => $max, 'default' => $default,
            'rules' => ['required', function ($attribute, $value, $fail) {
                if (! is_int($value) && ! is_string($value)) {
                    $fail('Isian harus berupa bilangan bulat.');
                }
            }, 'integer', "between:$min,$max"],
        ];
    }
}
