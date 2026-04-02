<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterSimpan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'master_simpan';

    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Relasi nanti ke tabel akun (jika sudah dibuat)
     * Contoh: Satu Master Simpan punya banyak Akun
     */
    // public function akuns()
    // {
    //     return $this->hasMany(AkunGame::class, 'simpan_id');
    // }
}
