<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class AkunGameImage extends Model
{
    protected $fillable = ['akun_game_id', 'path', 'sort_order'];

    protected $casts = ['sort_order' => 'integer'];

    public function akun(): BelongsTo
    {
        return $this->belongsTo(AkunGame::class, 'akun_game_id');
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/'.$this->path);
    }
}
