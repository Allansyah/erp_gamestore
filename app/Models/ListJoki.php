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
        'image', // Tambahkan image ke fillable
        'judul',
        'deskripsi',
        'harga',
        'estimasi_waktu',
        'package_requirement',
        'package_target',
        'status',
        'is_active',
    ];

    protected $appends = ['image_url']; // Tambahkan accessor untuk URL gambar

    public function game(): BelongsTo
    {
        return $this->belongsTo(KategoriGame::class, 'game_id');
    }

    // Accessor untuk mendapatkan URL gambar
    public function getImageUrlAttribute()
    {
        if ($this->image && file_exists(storage_path('app/public/' . $this->image))) {
            return asset('storage/' . $this->image);
        }
        return asset('assets/images/default-placeholder.png'); // Gambar default
    }

    // Method untuk menghapus file gambar
    public function deleteImage()
    {
        if ($this->image && file_exists(storage_path('app/public/' . $this->image))) {
            unlink(storage_path('app/public/' . $this->image));
        }
    }
}
