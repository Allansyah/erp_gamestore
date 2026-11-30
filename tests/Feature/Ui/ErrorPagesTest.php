<?php

namespace Tests\Feature\Ui;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Halaman error bermerek: pesan ramah, logo toko, tanpa detail teknis. */
class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_page_shows_branded_404(): void
    {
        $this->get('/halaman-yang-tidak-ada-xyz')->assertNotFound()
            ->assertSeeText('Halaman tidak ditemukan')
            ->assertSee('/brand/logo-horizontal-white.png', false)
            ->assertSee('wa.me/', false);
    }

    #[DataProvider('codes')]
    public function test_each_error_code_renders_friendly_copy_without_technical_message(int $code, string $heading): void
    {
        Route::get('/__err/'.$code, fn () => abort($code, 'SQLSTATE rahasia internal'));

        $this->get('/__err/'.$code)->assertStatus($code)
            ->assertSeeText($heading)->assertSeeText('Kode '.$code)
            ->assertDontSeeText('SQLSTATE rahasia internal');
    }

    public static function codes(): array
    {
        return [
            [401, 'Silakan masuk dulu'], [403, 'Akses tidak diizinkan'], [405, 'Permintaan tidak bisa diproses'],
            [419, 'Sesi halaman sudah habis'], [429, 'Terlalu banyak percobaan'],
            [500, 'Terjadi kendala di sistem kami'], [503, 'Toko sedang dalam perawatan'],
        ];
    }
}
