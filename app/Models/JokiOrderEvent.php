<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JokiOrderEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['joki_order_id', 'user_id', 'worker_id', 'type', 'from_status', 'to_status', 'note', 'attachment_path'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(JokiOrder::class, 'joki_order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
