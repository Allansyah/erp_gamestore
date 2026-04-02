<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class AkunGame extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'akun_game';

    protected $fillable = [
        'unique_code', // Tambahkan ini
        'game_id',
        'kategori_akun_id',
        'server_id',
        'simpan_id',
        'email',
        'password',
        'email_password',
        'level',
        'gender',
        'harga_beli',
        'harga_jual',
        'status',
        'sold_at',
        'is_rated',
        'tanggal_beli',
        'deskripsi',
        'catatan',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_rated' => 'boolean',
        'sold_at' => 'datetime',
    ];

    // Method untuk generate unique code
    // Method untuk generate unique code
    // Di file: app/Models/AkunGame.php

    public static function generateUniqueCode($gameId, $kategoriAkunId)
    {
        // Ambil data game dan tipe akun
        $game = KategoriGame::find($gameId);
        $tipeAkun = KategoriAkun::find($kategoriAkunId);

        // Ambil kode game dan kode tipe akun
        $gameCode = $game ? $game->code : 'UNKNOWN';
        $tipeCode = $tipeAkun ? $tipeAkun->kode_kategori : 'UNKNOWN';

        // HANYA 2 SEGMENT PERTAMA: GAME CODE + TIPE CODE
        // Generate random 12 karakter alfanumerik
        $random = Str::upper(Str::random(12));

        // FORMAT: (game code)-(tipe code)-(random 12)
        // Contoh: FF-AB-ENIBONEG4E9Z
        $uniqueCode = $gameCode . '-' . $tipeCode . '-' . $random;

        // Cek apakah sudah ada yang pakai kode ini
        while (self::where('unique_code', $uniqueCode)->exists()) {
            $random = Str::upper(Str::random(12));
            $uniqueCode = $gameCode . '-' . $tipeCode . '-' . $random;
        }

        return $uniqueCode;
    }
    // Event creating untuk auto-generate code
    protected static function booted()
    {
        static::creating(function ($akun) {
            if (empty($akun->unique_code)) {
                $akun->unique_code = self::generateUniqueCode($akun->game_id, $akun->kategori_akun_id);
            }
        });
    }

    // Relasi ke Game
    public function game(): BelongsTo
    {
        return $this->belongsTo(KategoriGame::class, 'game_id');
    }

    // Relasi ke Kategori Akun
    public function kategoriAkun(): BelongsTo
    {
        return $this->belongsTo(KategoriAkun::class, 'kategori_akun_id');
    }

    // Relasi ke Server
    public function server(): BelongsTo
    {
        return $this->belongsTo(ServerGame::class, 'server_id');
    }

    // Relasi ke Master Simpan (Profile Chrome)
    public function simpan(): BelongsTo
    {
        return $this->belongsTo(MasterSimpan::class, 'simpan_id');
    }

    // Relasi Many to Many ke Character
    public function characters(): BelongsToMany
    {
        return $this->belongsToMany(MasterCharacter::class, 'akun_game_character', 'akun_game_id', 'character_id');
    }
}
