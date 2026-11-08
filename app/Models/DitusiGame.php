<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DitusiGame extends Model
{
    use SoftDeletes;

    protected $table = 'ditusi_games';
    protected $fillable = ['game_code', 'title', 'product_amount', 'user_information', 'is_active'];
    protected $casts = [
        'user_information' => 'array',
        'is_active' => 'boolean',
        'product_amount' => 'integer',
    ];

    public function products()
    {
        return $this->hasMany(DitusiProduct::class, 'game_code', 'game_code');
    }
}
