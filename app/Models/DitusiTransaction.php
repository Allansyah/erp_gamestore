<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DitusiTransaction extends Model
{
    use HasFactory;

    protected $table = 'ditusi_transactions';
    protected $fillable = [
        'user_id', 'ditusi_transaction_id', 'reference_id', 'product_code',
        'product_name', 'game_name', 'amount', 'initial_price', 'gross_amount',
        'status', 'form_details', 'end_user_ip', 'error_message', 'paid_at',
    ];
    protected $casts = [
        'form_details' => 'array',
        'initial_price' => 'integer',
        'gross_amount' => 'integer',
        'amount' => 'integer',
        'paid_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function product()
    {
        return $this->belongsTo(DitusiProduct::class, 'product_code', 'product_code');
    }

    public function isSuccess(): bool
    {
        return $this->status === 'SUCCESS';
    }

    public function isPending(): bool
    {
        return $this->status === 'PENDING ORDER' || $this->status === 'PROCESS';
    }
}
