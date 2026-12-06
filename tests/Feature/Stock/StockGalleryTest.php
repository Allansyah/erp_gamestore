<?php

namespace Tests\Feature\Stock;

use App\Models\AkunGame;
use App\Services\Stock\StockAccounts;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Keputusan owner 30-11-2026: galeri maks 8 foto per akun, satu sampul untuk katalog,
 * urutan bisa diatur. Foto pertama = sampul (disalin ke kolom lama `akun_game.image`).
 */
class StockGalleryTest extends StockTestCase
{
    private function photos(AkunGame $account, int $count): array
    {
        $images = [];
        for ($i = 1; $i <= $count; $i++) {
            $path = "master-akun/uji-{$account->id}-{$i}.jpg";
            Storage::disk('public')->put($path, 'x');
            $images[] = $account->images()->create(['path' => $path, 'sort_order' => $i]);
        }

        return $images;
    }

    public function test_upload_multiple_photos_and_first_becomes_catalog_cover(): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff('create'));

        $this->postJson(route('my-account.store'), $this->payload() + [
            'images' => [
                UploadedFile::fake()->image('satu.jpg'),
                UploadedFile::fake()->image('dua.jpg'),
            ],
        ])->assertOk();

        $account = AkunGame::latest('id')->firstOrFail();
        $this->assertCount(2, $account->images);
        $cover = $account->images->first();
        $this->assertSame(basename($cover->path), $account->image);
        Storage::disk('public')->assertExists($cover->path);
        $this->assertCount(2, $account->fresh()->gallery());
    }

    public function test_drag_order_changes_cover_and_delete_removes_file(): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff('update'));
        $account = $this->account();
        [$first, $second] = $this->photos($account, 2);
        $account->update(['image' => basename($first->path)]);

        $this->patchJson(route('my-account.update', $account), [
            'image_order' => [$second->id, $first->id],
        ])->assertOk();

        $account->refresh();
        $this->assertSame($second->id, $account->images()->first()->id);
        $this->assertSame(basename($second->path), $account->image);

        $this->patchJson(route('my-account.update', $account), [
            'delete_images' => [$second->id],
        ])->assertOk();

        $this->assertDatabaseMissing('akun_game_images', ['id' => $second->id]);
        Storage::disk('public')->assertMissing($second->path);
        $this->assertSame(basename($first->path), $account->fresh()->image);
    }

    public function test_gallery_is_capped_at_eight_photos(): void
    {
        Storage::fake('public');
        $account = $this->account();
        $this->photos($account, StockAccounts::MAX_IMAGES);

        $this->actingAs($this->staff('update'));
        $this->patchJson(route('my-account.update', $account), [
            'images' => [UploadedFile::fake()->image('lebih.jpg')],
        ])->assertStatus(422);

        $this->actingAs($this->staff('create'));
        $this->postJson(route('my-account.store'), $this->payload() + [
            'images' => array_map(
                fn ($i) => UploadedFile::fake()->image("banyak-{$i}.jpg"),
                range(1, StockAccounts::MAX_IMAGES + 1),
            ),
        ])->assertStatus(422);

        $this->assertSame(StockAccounts::MAX_IMAGES, $account->fresh()->images()->count());
    }

    public function test_rejected_gallery_update_keeps_photos_marked_for_delete(): void
    {
        Storage::fake('public');
        $account = $this->account();
        $photos = $this->photos($account, StockAccounts::MAX_IMAGES);

        // 8 - 1 dihapus + 2 baru = 9 > 8 → ditolak; foto yang ditandai hapus harus tetap ada.
        $this->actingAs($this->staff('update'));
        $this->patchJson(route('my-account.update', $account), [
            'delete_images' => [$photos[0]->id],
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ])->assertStatus(422);

        $this->assertDatabaseHas('akun_game_images', ['id' => $photos[0]->id]);
        Storage::disk('public')->assertExists($photos[0]->path);
        $this->assertSame(StockAccounts::MAX_IMAGES, $account->fresh()->images()->count());
    }

    public function test_public_detail_shows_gallery_and_lightbox(): void
    {
        Storage::fake('public');
        $account = $this->account(['status' => 'ready', 'is_active' => true]);
        $this->photos($account, 3);

        $this->get(route('account.detail', $account->id))
            ->assertOk()
            ->assertSee('Foto lainnya')
            ->assertSee('Perbesar foto akun')
            ->assertSee($account->images()->first()->url);
    }
}
