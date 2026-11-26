<?php

namespace Tests\Feature\Review;

use App\Models\JokiOrder;
use App\Models\Review;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 4 — REV-01/02: ulasan pembeli sah, satu per pesanan, agregat published, moderasi beralasan, balasan admin.
 */
class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $admin;
    private int $serviceId;
    private int $gameId;
    private JokiOrder $order;
    private Transaction $tx;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('Customer', 'web');
        Role::findOrCreate('Superuser', 'web');
        foreach (['read cx', 'read cx/reviews', 'update cx/reviews'] as $p) {
            Permission::findOrCreate($p, 'web');
        }
        Role::findOrCreate('Administrator', 'web')->givePermissionTo(['read cx', 'read cx/reviews', 'update cx/reviews']);

        $this->customer = User::factory()->create(['name' => 'Budi Santoso']);
        $this->customer->assignRole('Customer');
        $this->admin = User::factory()->create();
        $this->admin->assignRole('Administrator');

        $this->gameId = DB::table('kategori_game')->insertGetId(['name' => 'Mobile Legends', 'code' => 'ML', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->serviceId = DB::table('list_jokis')->insertGetId(['game_id' => $this->gameId, 'judul' => 'Joki Mythic', 'harga' => 50000, 'status' => 'ready', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->order = JokiOrder::create([
            'order_number' => 'JOKI-REV-1', 'user_id' => $this->customer->id, 'list_joki_id' => $this->serviceId, 'service_snapshot' => ['judul' => 'Joki Mythic'],
            'game_user_id' => 'x', 'amount' => 50000, 'payment_status' => 'paid', 'status' => 'completed',
        ]);
        $akunId = DB::table('akun_game')->insertGetId(['game_id' => $this->gameId, 'judul' => 'Akun Sultan', 'status' => 'sold', 'created_at' => now(), 'updated_at' => now()]);
        $this->tx = Transaction::create(['akun_game_id' => $akunId, 'user_id' => $this->customer->id, 'transaction_id' => 'INV-REV', 'amount' => 10000, 'status' => 'paid']);
    }

    private function review(string $kind, int $id, array $data, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->customer)->post("/ulasan/tulis/{$kind}/{$id}", $data);
    }

    public function test_buyer_reviews_completed_joki_order_and_it_shows_on_service_page(): void
    {
        $this->actingAs($this->customer)->get('/ulasan-saya')->assertOk()->assertSee('JOKI-REV-1')->assertSee('Menunggu ulasan');

        $this->review('joki', $this->order->id, ['rating' => 5, 'comment' => 'Cepat dan rapi'])->assertRedirect(route('reviews.mine'));
        $review = Review::firstOrFail();
        $this->assertSame($this->serviceId, $review->list_joki_id);
        $this->assertSame($this->gameId, $review->game_id);
        $this->assertSame(1, $this->admin->notifications()->count());

        auth()->guard('web')->logout(); // halaman publik dilihat tamu
        $this->get("/joki/service/{$this->serviceId}")->assertOk()
            ->assertSee('Cepat dan rapi')->assertSee('Budi S.')->assertDontSee('Budi Santoso')
            ->assertSee('Pembeli terverifikasi')->assertSee('5.0');
    }

    public function test_ineligible_and_foreign_orders_are_rejected(): void
    {
        $this->order->update(['status' => 'in_progress']);
        $this->review('joki', $this->order->id, ['rating' => 5])->assertSessionHas('error');

        $this->order->update(['status' => 'completed', 'payment_status' => 'refunded']);
        $this->review('joki', $this->order->id, ['rating' => 1])->assertSessionHas('error');

        $this->tx->update(['status' => 'pending']);
        $this->review('akun', $this->tx->id, ['rating' => 4])->assertSessionHas('error');

        $this->review('akun', $this->tx->id, ['rating' => 4], User::factory()->create())->assertForbidden();
        $this->review('joki', $this->order->id, ['rating' => 9])->assertSessionHasErrors('rating');
        $this->assertSame(0, Review::count());
    }

    public function test_one_review_per_order_owner_can_edit_and_db_enforces_uniqueness(): void
    {
        $this->review('joki', $this->order->id, ['rating' => 2, 'comment' => 'Lama'])->assertRedirect();
        $this->review('joki', $this->order->id, ['rating' => 4, 'comment' => 'Ternyata oke'])->assertSessionHas('success', 'Ulasan diperbarui.');

        $this->assertSame(1, Review::count());
        $this->assertSame(4, Review::first()->rating);

        $this->expectException(QueryException::class);
        Review::create(['user_id' => $this->customer->id, 'reviewable_type' => JokiOrder::class, 'reviewable_id' => $this->order->id, 'rating' => 1]);
    }

    public function test_admin_hides_with_reason_cannot_change_rating_and_aggregate_excludes_hidden(): void
    {
        $this->review('joki', $this->order->id, ['rating' => 1, 'comment' => 'Spam promo link judi']);
        $review = Review::firstOrFail();

        $this->actingAs($this->admin)->post("/cx/reviews/{$review->id}/moderate", ['status' => 'hidden'])->assertSessionHasErrors('reason');
        $this->actingAs($this->admin)->post("/cx/reviews/{$review->id}/moderate", ['status' => 'hidden', 'reason' => 'Spam / promosi', 'rating' => 5])
            ->assertSessionHas('success');

        $review->refresh();
        $this->assertSame('hidden', $review->status);
        $this->assertSame(1, $review->rating, 'Admin tidak bisa mengubah rating');
        $this->assertDatabaseHas('activity_log', ['log_name' => 'ulasan', 'description' => 'ulasan disembunyikan', 'causer_id' => $this->admin->id]);

        $this->get("/joki/service/{$this->serviceId}")->assertOk()->assertDontSee('Spam promo')->assertSee('Belum ada ulasan');
        $this->assertSame(0, Review::summary(['list_joki_id' => $this->serviceId])['count']);
    }

    public function test_admin_reply_is_public_and_buyer_notified(): void
    {
        $this->review('akun', $this->tx->id, ['rating' => 4, 'comment' => 'Akun sesuai deskripsi']);
        $review = Review::firstOrFail();

        $this->actingAs($this->admin)->post("/cx/reviews/{$review->id}/reply", ['reply' => 'Terima kasih kak!'])->assertSessionHas('success');
        $this->assertSame(1, $this->customer->notifications()->count());

        // Agregat akun per game
        $this->get('/games/ML')->assertOk()->assertSee('Akun sesuai deskripsi')->assertSee('Terima kasih kak!');
        $this->get('/ulasan?jenis=akun')->assertOk()->assertSee('Akun sesuai deskripsi');
        $this->get('/ulasan?jenis=joki')->assertOk()->assertDontSee('Akun sesuai deskripsi');
    }

    public function test_star_filter_on_public_page(): void
    {
        $this->review('joki', $this->order->id, ['rating' => 5, 'comment' => 'Mantap jiwa']);
        $this->review('akun', $this->tx->id, ['rating' => 2, 'comment' => 'Agak lambat']);

        $this->get('/ulasan?bintang=2')->assertOk()->assertSee('Agak lambat')->assertDontSee('Mantap jiwa');
        $this->get('/ulasan')->assertOk()->assertSee('Agak lambat')->assertSee('Mantap jiwa')->assertSee('3.5');
    }

    public function test_only_review_managers_access_admin_page(): void
    {
        $joki = User::factory()->create();
        $joki->assignRole('Joki');
        $this->review('joki', $this->order->id, ['rating' => 3]);
        $review = Review::firstOrFail();

        $this->actingAs($joki)->get('/cx/reviews')->assertForbidden();
        $this->actingAs($joki)->post("/cx/reviews/{$review->id}/reply", ['reply' => 'x'])->assertForbidden();
        $this->actingAs($this->customer)->get('/cx/reviews')->assertForbidden();
        $this->actingAs($this->admin)->get('/cx/reviews')->assertOk()->assertSee('Budi Santoso');
    }
}
