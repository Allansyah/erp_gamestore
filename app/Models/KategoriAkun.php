<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KategoriAkun extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kategori_akun';

    protected $fillable = [
        'game_id',
        'nama_tipe',
        'kode_kategori', // Tambahkan ini

        'deskripsi',
        'is_active',
    ];

    public function game()
    {
        return $this->belongsTo(KategoriGame::class, 'game_id');
    }
}
