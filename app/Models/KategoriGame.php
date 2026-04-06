<?php

namespace App\Models;


use App\Models\ServerGame;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KategoriGame extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kategori_game';

    protected $fillable = [
        'image',
        'name',
        'code',
        'description',
        'is_active',
    ];

    protected $appends = ['image_url'];



    public function getImageUrlAttribute()
    {
        if ($this->image) {
            return asset('storage/master-game/' . $this->image);
        }
        // Return gambar placeholder jika tidak ada
        return 'https://via.placeholder.com/100x100?text=No+Image';
    }

    public function kategoriAkun()
    {
        return $this->hasMany(KategoriAkun::class, 'game_id');
    }

    public function servers(): HasMany
    {
        return $this->hasMany(ServerGame::class, 'kategori_game_id');
    }

    // Tambahkan di dalam class KategoriGame

    public function characters()
    {
        return $this->hasMany(MasterCharacter::class, 'game_id');
    }

    public function getSlugAttribute()
    {
        return strtolower(str_replace(' ', '-', $this->code));
    }
}
