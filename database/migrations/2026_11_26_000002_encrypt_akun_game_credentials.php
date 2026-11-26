<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 — SEC-03 / ACC-03: enkripsi kredensial akun game (reversible, butuh APP_KEY yang sama).
 * Format kompatibel dengan cast 'encrypted' Eloquent (Crypt::encryptString).
 * Idempotent: nilai yang sudah terenkripsi dilewati.
 */
return new class extends Migration
{
    private const COLUMNS = ['email', 'password', 'email_password'];

    public function up(): void
    {
        // Ciphertext lebih panjang dari 255 karakter
        Schema::table('akun_game', function (Blueprint $table) {
            foreach (self::COLUMNS as $col) {
                $table->text($col)->nullable()->change();
            }
        });

        DB::transaction(function () {
            DB::table('akun_game')->select(array_merge(['id'], self::COLUMNS))->orderBy('id')->lockForUpdate()
                ->each(function ($row) {
                    $updates = [];
                    foreach (self::COLUMNS as $col) {
                        $value = $row->{$col};
                        if ($value === null || $this->isEncrypted($value)) {
                            continue;
                        }
                        $cipher = Crypt::encryptString($value);
                        if (Crypt::decryptString($cipher) !== $value) {
                            throw new RuntimeException("Verifikasi enkripsi gagal untuk akun_game #{$row->id}");
                        }
                        $updates[$col] = $cipher;
                    }
                    if ($updates) {
                        DB::table('akun_game')->where('id', $row->id)->update($updates);
                    }
                });
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            DB::table('akun_game')->select(array_merge(['id'], self::COLUMNS))->orderBy('id')->lockForUpdate()
                ->each(function ($row) {
                    $updates = [];
                    foreach (self::COLUMNS as $col) {
                        if ($row->{$col} !== null && $this->isEncrypted($row->{$col})) {
                            $updates[$col] = Crypt::decryptString($row->{$col});
                        }
                    }
                    if ($updates) {
                        DB::table('akun_game')->where('id', $row->id)->update($updates);
                    }
                });
        });

        Schema::table('akun_game', function (Blueprint $table) {
            foreach (self::COLUMNS as $col) {
                $table->string($col)->nullable()->change();
            }
        });
    }

    private function isEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);
            return true;
        } catch (DecryptException) {
            return false;
        }
    }
};
