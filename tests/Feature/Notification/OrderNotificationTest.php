<?php

namespace Tests\Feature\Notification;

use App\Models\JokiOrder;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * NOT-01: notifikasi status pesanan hanya ke penerima sah; email hanya untuk kejadian penting; event ulang tidak dobel.
 */
class OrderNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $admin;
    private User $joki;
    private int $serviceId;
    private int $gameId;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('Superuser', 'web');
        foreach (['read joki/orders', 'update joki/orders'] as $p) {
            Permission::findOrCreate($p, 'web');
        }
        Role::findOrCreate('Administrator', 'web')->givePermissionTo(['read joki/orders', 'update joki/orders']);

        $this->customer = User::factory()->create();
        $this->admin = User::factory()->create();
        $this->admin->assignRole('Administrator');
        $this->joki = User::factory()->create();
        $this->joki->assignRole('Joki');

        $this->gameId = DB::table('kategori_game')->insertGetId(['name' => 'ML', 'code' => 'ML', 'created_at' => now(), 'updated_at' => now()]);
        $this->serviceId = DB::table('list_jokis')->insertGetId(['game_id' => $this->gameId, 'judul' => 'Joki', 'harga' => 50000, 'status' => 'ready', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function kinds(User $user): array
    {
        return $user->notifications()->get()->map(fn ($n) => $n->data['title'])->all();
    }

    public function test_joki_lifecycle_notifies_right_people_and_mails_only_important_events(): void
    {
        Notification::fake();
        $order = JokiOrder::create([
            'order_number' => 'JOKI-N1', 'user_id' => $this->customer->id, 'list_joki_id' => $this->serviceId, 'service_snapshot' => ['judul' => 'Joki'],
            'game_user_id' => 'x', 'amount' => 50000, 'payment_status' => 'pending', 'status' => 'waiting_payment',
        ]);

        $this->assertSame('paid', $order->markPaid(['paid_amount' => 50000]));
        $this->assertSame('already_paid', $order->markPaid(['paid_amount' => 50000]), 'Webhook ulang');
        $order->transition('assigned', $this->admin, 'x', ['assigned_user_id' => $this->joki->id], 'assign');
        $order->transition('in_progress', $this->joki, 'mulai');
        $order->transition('awaiting_confirmation', $this->joki, 'bukti');
        $order->transition('completed', $this->customer, 'ok');

        // Email hanya: pembayaran diterima & bukti selesai (masing-masing sekali)
        $mails = 0;
        Notification::assertSentTo($this->customer, SystemNotification::class, function ($n, $channels) use (&$mails) {
            if (in_array('mail', $channels, true)) {
                $mails++;
            }
            return true;
        });
        $this->assertSame(2, $mails);
        Notification::assertSentToTimes($this->customer, SystemNotification::class, 7); // 5 database + 2 mail (dikirim terpisah)
        Notification::assertSentTo($this->joki, SystemNotification::class, fn ($n) => $n->title === 'Order baru ditugaskan');
        Notification::assertSentTo($this->admin, SystemNotification::class, fn ($n) => $n->title === 'Order joki baru');
        Notification::assertNotSentTo($this->joki, SystemNotification::class, fn ($n) => $n->title === 'Pembayaran joki diterima');
    }

    public function test_customer_titles_are_stored_once_per_event(): void
    {
        $order = JokiOrder::create([
            'order_number' => 'JOKI-N2', 'user_id' => $this->customer->id, 'list_joki_id' => $this->serviceId, 'service_snapshot' => ['judul' => 'Joki'],
            'game_user_id' => 'x', 'amount' => 50000, 'payment_status' => 'pending', 'status' => 'waiting_payment',
        ]);
        $order->markPaid(['paid_amount' => 50000]);
        $order->markPaid(['paid_amount' => 50000]);

        $this->assertSame(['Pembayaran joki diterima'], $this->kinds($this->customer));
        $this->assertSame([], $this->kinds($this->joki));
    }

    public function test_account_payment_notifies_buyer(): void
    {
        $akunId = DB::table('akun_game')->insertGetId(['game_id' => $this->gameId, 'judul' => 'Akun', 'status' => 'ready', 'created_at' => now(), 'updated_at' => now()]);
        $tx = Transaction::create(['akun_game_id' => $akunId, 'user_id' => $this->customer->id, 'transaction_id' => 'INV-N', 'amount' => 10000, 'status' => 'pending']);

        $this->assertSame('paid', $tx->markPaid(['paid_amount' => 10000]));
        $tx->markPaid(['paid_amount' => 10000]);

        $this->assertSame(['Pembayaran diterima'], $this->kinds($this->customer));
        $this->assertSame([], $this->kinds($this->admin));
    }
}
