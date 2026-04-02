<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListJoki extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'game_id',
        // HAPUS 'kategori_joki_id'
        'judul',
        'deskripsi',
        'harga',
        'estimasi_waktu',
        'status',
        'is_active',
    ];

    public function game(): BelongsTo
    {
        return $this->belongsTo(KategoriGame::class, 'game_id');
    }
}
