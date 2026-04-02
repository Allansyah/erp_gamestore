<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterCharacter extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'master_character';

    protected $fillable = [
        'game_id',
        'name',
        'rarity',
        'element',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'rarity' => 'integer',
    ];

    /**
     * Relasi ke Game
     */
    public function game(): BelongsTo
    {
        return $this->belongsTo(KategoriGame::class, 'game_id');
    }
}
