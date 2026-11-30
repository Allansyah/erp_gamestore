<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class AkunGame extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    // Audit harga & status stok. Kredensial TIDAK pernah dicatat.
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('stok')
            ->logOnly(['judul', 'harga_beli', 'harga_jual', 'status', 'is_active', 'quarantined_at', 'secured_at', 'secured_by'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $table = 'akun_game';

    protected $fillable = [
        'unique_code',
        'image', // TAMBAHKAN INI
        'judul', // TAMBAHKAN INI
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
        'sold_at', 'quarantined_at', 'secured_at', 'secured_by',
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
        'quarantined_at' => 'datetime',
        'secured_at' => 'datetime',
        // SEC-03: kredensial akun game terenkripsi di database (butuh APP_KEY yang sama)
        'email' => 'encrypted',
        'password' => 'encrypted',
        'email_password' => 'encrypted',
    ];

    // Kredensial tidak pernah ikut serialisasi (JSON/array/cache)
    protected $hidden = ['email', 'password', 'email_password'];

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'akun_game_id');
    }

    /** Galeri foto (maks 8, urut sesuai sort_order). Foto pertama = sampul katalog. */
    public function images()
    {
        return $this->hasMany(AkunGameImage::class, 'akun_game_id')->orderBy('sort_order')->orderBy('id');
    }

    public function gallery(): array
    {
        return $this->images->map(fn (AkunGameImage $image) => [
            'id' => $image->id,
            'url' => $image->url,
        ])->all();
    }
    // Tagihan aktif (sedang dibayar seseorang) — hanya dipakai untuk menampilkan perkiraan kapan akun tersedia lagi
    public function pendingTransaction()
    {
        return $this->hasOne(Transaction::class, 'akun_game_id')->where('status', 'pending')->latest('id');
    }

    /**
     * Query katalog publik: akun siap jual + akun yang sedang dibayar (tampil dengan label "Sedang dibeli",
     * keputusan owner 29-11-2026). Akun siap jual di urutan atas. Relasi dimuat sekaligus (tanpa N+1).
     */
    public function scopeForCatalog($query)
    {
        return $query->visibleInCatalog()->whereIn('status', ['ready', 'pending'])
            ->with(['game', 'kategoriAkun', 'server', 'characters', 'pendingTransaction:id,akun_game_id,status,expired_at'])
            ->orderByRaw("CASE WHEN status = 'ready' THEN 0 ELSE 1 END");
    }

    public function scopeVisibleInCatalog($query)
    {
        return $query->where('is_active', true)->whereNull('quarantined_at');
    }

    public function isPurchasable(): bool
    {
        return $this->status === 'ready' && $this->is_active && ! $this->quarantined_at;
    }

    public function stockStatus(): string
    {
        return $this->quarantined_at ? 'quarantine' : $this->status;
    }

    public function stockValuesLocked(): bool
    {
        return $this->stockStatus() !== 'ready';
    }

    public function stockProfit(): int|float
    {
        return $this->harga_jual - $this->harga_beli;
    }

    public function stockMargin(): ?float
    {
        return $this->harga_jual > 0 ? 100 * ($this->stockProfit() / $this->harga_jual) : null;
    }

    // Method untuk menandai akun sebagai terjual
    public function markAsSold()
    {
        $this->update([
            'status' => 'sold',
            'sold_at' => now()
        ]);
    }

    protected $appends = ['image_url']; // TAMBAHKAN INI

    // Accessor untuk URL gambar
    public function getImageUrlAttribute()
    {
        if ($this->image && !empty($this->image)) {
            if (Storage::disk('public')->exists('master-akun/' . $this->image)) {
                return asset('storage/master-akun/' . $this->image);
            }
        }
        return null;
    }

    // Method untuk generate unique code
    public static function generateUniqueCode($gameId, $kategoriAkunId)
    {
        $game = KategoriGame::find($gameId);
        $tipeAkun = KategoriAkun::find($kategoriAkunId);

        $prefix = mb_substr(($game?->code ?? 'UNKNOWN').'-'.($tipeAkun?->kode_kategori ?? 'UNKNOWN'), 0, 37);
        do {
            $uniqueCode = $prefix.'-'.Str::upper(Str::random(12));
        } while (self::withTrashed()->where('unique_code', $uniqueCode)->exists());

        return $uniqueCode;
    }

    protected static function booted()
    {
        static::creating(function ($akun) {
            if (empty($akun->unique_code)) {
                $akun->unique_code = self::generateUniqueCode($akun->game_id, $akun->kategori_akun_id);
            }
        });

        // Simpan foto bersama stok yang diarsipkan.
        static::forceDeleting(function ($akun) {
            $paths = $akun->images()->pluck('path')->all();
            if ($akun->image) {
                $paths[] = 'master-akun/'.$akun->image;
            }

            foreach (array_unique(array_filter($paths)) as $path) {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
        });
    }

    // Relasi-relasi yang sudah ada...
    public function game(): BelongsTo
    {
        return $this->belongsTo(KategoriGame::class, 'game_id');
    }

    public function kategoriAkun(): BelongsTo
    {
        return $this->belongsTo(KategoriAkun::class, 'kategori_akun_id');
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(ServerGame::class, 'server_id');
    }

    public function simpan(): BelongsTo
    {
        return $this->belongsTo(MasterSimpan::class, 'simpan_id');
    }

    public function characters(): BelongsToMany
    {
        return $this->belongsToMany(MasterCharacter::class, 'akun_game_character', 'akun_game_id', 'character_id');
    }
}
