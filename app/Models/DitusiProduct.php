<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DitusiProduct extends Model
{
    use SoftDeletes;

    protected $table = 'ditusi_products';
    protected $fillable = ['product_code', 'game_name', 'game_code', 'name', 'description', 'price', 'in_game_currency', 'status', 'region', 'is_active'];
    protected $casts = [
        'price' => 'integer',
        'is_active' => 'boolean',
    ];

    public function game()
    {
        return $this->belongsTo(DitusiGame::class, 'game_code', 'game_code');
    }
}
