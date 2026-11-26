<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JokiViolation extends Model
{
    protected $fillable = ['user_id', 'rule_id', 'joki_order_id', 'source', 'note', 'created_by'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(JokiViolationRule::class, 'rule_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(JokiOrder::class, 'joki_order_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
