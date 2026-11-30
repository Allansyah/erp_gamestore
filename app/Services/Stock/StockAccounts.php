<?php

namespace App\Services\Stock;

use App\Models\AkunGame;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class StockAccounts
{
    private const ATTRIBUTES = [
        'judul', 'game_id', 'kategori_akun_id', 'server_id', 'simpan_id', 'level', 'gender',
        'harga_beli', 'harga_jual', 'email', 'password', 'email_password', 'tanggal_beli',
        'deskripsi', 'catatan', 'is_active',
    ];

    public const CREDENTIALS = ['email', 'password', 'email_password'];

    /** Keputusan owner 30-11-2026: maksimal 8 foto per akun. */
    public const MAX_IMAGES = 8;

    public const STATUSES = [
        'ready' => ['Siap', 'success'],
        'pending' => ['Dipesan', 'warning'],
        'sold' => ['Terjual', 'primary'],
        'quarantine' => ['Karantina', 'danger'],
    ];

    public static function maskEmail(?string $email): ?string
    {
        if ($email === null || $email === '') {
            return null;
        }

        if (strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return '••••';
        }

        [$name, $domain] = explode('@', $email, 2);
        $suffix = str_contains($domain, '.') ? Str::afterLast($domain, '.') : '';
        $host = Str::beforeLast($domain, '.');

        $mask = fn ($text) => mb_substr($text, 0, min(2, max(0, mb_strlen($text) - 1))).'***';

        return $mask($name).'@'.$mask($host).($suffix !== '' ? '.'.$suffix : '');
    }

    public function create(array $validated, ?UploadedFile $image = null): AkunGame
    {
        return $this->withImage($image, function (?string $filename) use ($validated) {
            $data = Arr::only($validated, self::ATTRIBUTES);
            $akun = AkunGame::create($data + ['status' => 'ready', 'is_active' => false, 'image' => $filename]);
            $akun->characters()->sync($validated['character_ids'] ?? []);

            return $akun;
        });
    }

    public function serializeEmailWrites(callable $write): mixed
    {
        return Cache::lock('stock:email-writes', 180)->block(10, $write);
    }

    public function update(AkunGame $akun, array $validated, ?UploadedFile $image): void
    {
        $previousImage = null;
        $persist = function () use ($akun, $validated, $image, &$previousImage) {
            $this->withImage($image, function (?string $filename) use ($akun, $validated, &$previousImage) {
                $locked = AkunGame::whereKey($akun->id)->lockForUpdate()->firstOrFail();
                $data = Arr::only($validated, self::ATTRIBUTES);
                foreach (self::CREDENTIALS as $field) {
                    if (($data[$field] ?? '') === '') {
                        unset($data[$field]);
                    }
                }

                if ($locked->stockValuesLocked()) {
                    foreach ([...self::CREDENTIALS, 'harga_beli', 'harga_jual'] as $field) {
                        if (array_key_exists($field, $data) && (string) $data[$field] !== (string) $locked->$field) {
                            throw ValidationException::withMessages([
                                $field => 'Kredensial dan harga dikunci untuk akun dipesan, terjual, atau dikarantina.',
                            ]);
                        }
                        unset($data[$field]);
                    }
                }

                $gameChanged = isset($data['game_id']) && (int) $data['game_id'] !== (int) $locked->game_id;
                if ($gameChanged) {
                    $data += ['kategori_akun_id' => null, 'server_id' => null];
                }

                // Cek konteks game jika form lain menyimpan perubahan setelah validasi.
                if (! isset($data['game_id']) && $akun->game_id !== $locked->game_id
                    && array_intersect(['server_id', 'kategori_akun_id', 'character_ids'], array_keys($validated))) {
                    throw ValidationException::withMessages(['game_id' => 'Game akun sudah berubah. Buka kembali form untuk memuat opsi terbaru.']);
                }

                if ($filename !== null || ($validated['delete_image'] ?? false)) {
                    $previousImage = $locked->image;
                    $data['image'] = $filename;
                }

                $locked->update($data);
                if ($gameChanged || array_key_exists('character_ids', $validated)) {
                    $locked->characters()->sync($validated['character_ids'] ?? []);
                }
            });
        };

        if (filled($validated['email'] ?? null)) {
            $this->serializeEmailWrites($persist);
        } else {
            $persist();
        }

        if ($previousImage) {
            Storage::disk('public')->delete('master-akun/'.$previousImage);
        }
    }

    private function withImage(?UploadedFile $image, callable $write): mixed
    {
        $filename = null;
        if ($image) {
            $filename = Str::uuid().'.'.$image->extension();
            if (! $image->storeAs('master-akun', $filename, 'public')) {
                throw new RuntimeException('Foto stok gagal disimpan.');
            }
        }

        try {
            return DB::transaction(fn () => $write($filename), 3);
        } catch (Throwable $e) {
            if ($filename) {
                Storage::disk('public')->delete('master-akun/'.$filename);
            }
            throw $e;
        }
    }

    /**
     * Galeri multi-foto (maks 8). Foto pertama menjadi sampul katalog dan disalin ke
     * kolom lama `akun_game.image` agar katalog/komponen lama tetap bekerja.
     *
     * @param  UploadedFile[]  $files
     * @param  int[]  $deleteIds
     * @param  int[]  $orderIds
     */
    public function syncImages(AkunGame $akun, array $files = [], array $deleteIds = [], array $orderIds = [], bool $deleteAll = false): void
    {
        $files = array_values(array_filter($files));
        $akun->refresh()->load('images');

        if ($deleteAll) {
            foreach ($akun->images as $image) {
                $this->deleteGalleryFile($image->path);
                $image->delete();
            }
            $akun->refresh()->load('images');
        }

        $existing = $akun->images->keyBy('id');
        foreach (array_unique(array_map('intval', $deleteIds)) as $id) {
            if ($image = $existing->get($id)) {
                $this->deleteGalleryFile($image->path);
                $image->delete();
                $existing->forget($id);
            }
        }

        if ($existing->count() + count($files) > self::MAX_IMAGES) {
            throw ValidationException::withMessages([
                'images' => 'Maksimal '.self::MAX_IMAGES.' foto per akun. Hapus beberapa foto dulu.',
            ]);
        }

        foreach ($files as $file) {
            $path = $file->store('master-akun', 'public');
            $akun->images()->create(['path' => $path, 'sort_order' => self::MAX_IMAGES]);
        }

        // Urutan akhir: id dari `image_order[]`, lalu sisanya menurut urutan lama.
        $akun->refresh()->load('images');
        $ordered = collect($orderIds)->map(fn ($id) => (int) $id)->filter()->unique();
        $sequence = $ordered->filter(fn ($id) => $akun->images->contains('id', $id));
        $sequence = $sequence->concat($akun->images->pluck('id')->diff($sequence));

        $position = 0;
        foreach ($sequence as $id) {
            $akun->images()->whereKey($id)->update(['sort_order' => $position++]);
        }

        $this->syncCover($akun->refresh());
    }

    public function syncCover(AkunGame $akun): void
    {
        $first = $akun->images()->first();
        $cover = $first ? basename($first->path) : null;

        if ($akun->image !== $cover) {
            $akun->update(['image' => $cover]);
        }
    }

    private function deleteGalleryFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
