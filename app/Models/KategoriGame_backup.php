<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KategoriGame extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kategori_game';

    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
    ];

    public function kategoriAkun()
    {
        return $this->hasMany(KategoriAkun::class, 'game_id');
    }
}
