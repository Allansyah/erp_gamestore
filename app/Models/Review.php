<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * REV-01/02: satu ulasan per pesanan selesai dari pembeli sah (unique constraint di DB).
 * Agregat hanya dari ulasan 'published'. Admin bisa membalas & moderasi (beralasan), TIDAK bisa mengubah rating.
 */
class Review extends Model
{
    use LogsActivity;

    // Hanya kolom milik pembeli yang mass-assignable; moderasi/balasan diisi lewat forceFill di controller admin
    protected $fillable = ['user_id', 'reviewable_type', 'reviewable_id', 'list_joki_id', 'game_id', 'rating', 'comment'];

    protected $casts = ['rating' => 'integer', 'moderated_at' => 'datetime', 'replied_at' => 'datetime'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('ulasan')
            ->logOnly(['rating', 'comment', 'status', 'moderation_reason', 'reply'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ListJoki::class, 'list_joki_id')->withTrashed();
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(KategoriGame::class, 'game_id');
    }

    public function replier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    // Nama ditampilkan publik tanpa nama lengkap (privasi): "Budi S."
    public function publicName(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->user?->name)) ?: [];
        $first = $parts[0] ?? 'Pembeli';

        return count($parts) > 1 ? $first . ' ' . mb_strtoupper(mb_substr(end($parts), 0, 1)) . '.' : $first;
    }

    public function kindLabel(): string
    {
        return $this->reviewable_type === JokiOrder::class ? 'Jasa Joki' : 'Pembelian Akun';
    }

    public function itemLabel(): string
    {
        $item = $this->reviewable;

        return $item instanceof JokiOrder
            ? ($item->service_snapshot['judul'] ?? 'Jasa Joki')
            : ($item?->akunGame?->judul ?? 'Akun game');
    }

    // null = boleh mengulas; selain itu alasan ditolak (dihitung server, bukan dari input)
    public static function eligibilityError(JokiOrder|Transaction $item, User $user): ?string
    {
        if ((int) $item->user_id !== $user->id) {
            return 'Pesanan ini bukan milik Anda.';
        }
        if ($item instanceof JokiOrder) {
            return $item->status === 'completed' && $item->payment_status === 'paid'
                ? null : 'Ulasan bisa diberikan setelah pesanan joki selesai.';
        }

        return $item->status === 'paid' ? null : 'Ulasan hanya untuk pembelian akun yang sudah dibayar dan diterima.';
    }

    /**
     * Ringkasan publik: rata-rata, jumlah, distribusi bintang, daftar ulasan (opsional filter bintang).
     */
    public static function summary(array $where, ?int $stars = null, int $limit = 10): array
    {
        $base = self::published()->where($where);
        $distribution = (clone $base)->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $count = (int) $distribution->sum();

        return [
            'count' => $count,
            'average' => $count ? round((clone $base)->avg('rating'), 1) : null,
            'distribution' => collect(range(5, 1))->mapWithKeys(fn ($r) => [$r => (int) ($distribution[$r] ?? 0)]),
            'stars' => $stars,
            'items' => (clone $base)->when($stars, fn ($q) => $q->where('rating', $stars))
                ->with('user:id,name')->latest('id')->limit($limit)->get(),
        ];
    }
}
