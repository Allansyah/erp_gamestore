<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

// Aturan indikator pelanggaran penjoki — diatur Superuser/Administrator (keputusan owner 2026-11-27)
class JokiViolationRule extends Model
{
    use LogsActivity;

    public const EVENT_TYPES = [
        'release' => 'Melepas order',
        'dispute' => 'Dikomplain pembeli',
        'rework' => 'Diminta kerjakan ulang',
    ];

    protected $fillable = ['name', 'event_type', 'threshold', 'window_days', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'threshold' => 'integer', 'window_days' => 'integer'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('pelanggaran')->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function eventLabel(): string
    {
        return self::EVENT_TYPES[$this->event_type] ?? $this->event_type;
    }
}
