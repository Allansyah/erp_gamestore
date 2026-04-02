<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerGame extends Model
{
    use HasFactory, SoftDeletes;

    // Tentukan nama tabel secara eksplisit karena tidak mengikuti konvensi jamak standar (server_games)
    protected $table = 'master_server_game';

    // Kolom yang boleh diisi secara massal (mass assignment)
    protected $fillable = [
        'kategori_game_id',
        'name',
        'code',
        'is_active',
    ];

    // Casting tipe data
    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Relasi BelongsTo: Server ini milik satu Kategori Game.
     */
    public function kategoriGame(): BelongsTo
    {
        return $this->belongsTo(KategoriGame::class, 'kategori_game_id');
    }
}
