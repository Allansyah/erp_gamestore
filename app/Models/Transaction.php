<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $table = 'transactions';

    protected $fillable = [
        'akun_game_id',
        'user_id',
        'transaction_id',
        'amount',
        'status',
        'payment_method',
        'payment_link',
        'paid_at',
        'payment_details',
        'expired_at'
    ];

    protected $casts = [
        'payment_details' => 'array',
        'paid_at' => 'datetime',
        'expired_at' => 'datetime',
        'amount' => 'integer'
    ];

    // Relasi ke AkunGame
    public function akunGame(): BelongsTo
    {
        return $this->belongsTo(AkunGame::class, 'akun_game_id');
    }

    // Relasi ke User (pembeli)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Cek status transaksi
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired';
    }

    // Scope untuk transaksi yang sudah dibayar
    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    // Scope untuk transaksi pending
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}