<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Notifications\SystemNotification;
use App\Support\Notify;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Log aktivitas (hanya Superuser & Administrator) dan lonceng notifikasi.
 */
class ActivityLogAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $joki;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('Customer', 'web');
        Permission::findOrCreate('read konfigurasi/activity-log', 'web');
        Role::findOrCreate('Administrator', 'web')->givePermissionTo('read konfigurasi/activity-log');

        $this->admin = User::factory()->create(['name' => 'Admin Satu']);
        $this->admin->assignRole('Administrator');
        $this->joki = User::factory()->create(['name' => 'Penjoki']);
        $this->joki->assignRole('Joki');
    }

    public function test_only_managers_can_open_activity_log(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('Customer');

        $this->actingAs($this->joki)->get('/konfigurasi/activity-log')->assertForbidden();
        $this->actingAs($customer)->get('/konfigurasi/activity-log')->assertForbidden();
        $this->actingAs($this->admin)->get('/konfigurasi/activity-log')->assertOk()->assertSee('Log Aktivitas');
    }

    public function test_filters_combine_and_sensitive_values_are_hidden(): void
    {
        activity('akses')->causedBy($this->admin)->performedOn($this->joki)->withProperties(['role' => 'Joki', 'password' => 'rahasia123'])->log('role diberikan');
        activity('refund')->causedBy($this->joki)->log('aksi penjoki');
        activity('joki')->log('aksi sistem otomatis');

        $this->actingAs($this->admin)->get('/konfigurasi/activity-log')->assertOk()
            ->assertSee('role diberikan')->assertSee('aksi penjoki')->assertSee('aksi sistem otomatis')
            ->assertDontSee('rahasia123')->assertSee('[disembunyikan]');

        $this->actingAs($this->admin)->get('/konfigurasi/activity-log?log_name=akses&causer_id=' . $this->admin->id)->assertOk()
            ->assertSee('role diberikan')->assertDontSee('aksi penjoki')->assertDontSee('aksi sistem otomatis');

        $this->actingAs($this->admin)->get('/konfigurasi/activity-log?system_only=1')->assertOk()
            ->assertSee('aksi sistem otomatis')->assertDontSee('aksi penjoki');

        $this->actingAs($this->admin)->get('/konfigurasi/activity-log?q=penjoki&date_from=' . now()->toDateString() . '&date_to=' . now()->toDateString())->assertOk()
            ->assertSee('aksi penjoki')->assertDontSee('role diberikan');

        $this->actingAs($this->admin)->get('/konfigurasi/activity-log?date_to=' . now()->subDay()->toDateString())->assertOk()
            ->assertSee('Tidak ada aktivitas');
    }

    public function test_notifications_open_mark_read_and_are_private(): void
    {
        Notify::user($this->joki, new SystemNotification('test', 'Judul Uji', 'Pesan uji', 'https://evil.example.com/joki/orders'));
        $notification = $this->joki->notifications()->firstOrFail();

        $this->actingAs($this->joki)->get('/notifikasi')->assertOk()->assertSee('Judul Uji');
        $this->actingAs($this->joki)->get('/notifikasi/jumlah')->assertJson(['unread' => 1]);

        // Milik orang lain → 404
        $this->actingAs($this->admin)->get("/notifikasi/{$notification->id}")->assertNotFound();

        // Hanya path yang dipakai → tidak bisa diarahkan ke domain lain
        $this->actingAs($this->joki)->get("/notifikasi/{$notification->id}")->assertRedirect(url('/joki/orders'));
        $this->assertNotNull($notification->fresh()->read_at);

        Notify::user($this->joki, new SystemNotification('test', 'Kedua', 'Pesan', null));
        $this->actingAs($this->joki)->post('/notifikasi/baca-semua')->assertSessionHas('success');
        $this->assertSame(0, $this->joki->unreadNotifications()->count());
    }

    public function test_customer_sees_storefront_notification_page(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('Customer');
        Notify::user($customer, new SystemNotification('refund_completed', 'Refund selesai', 'Dana sudah ditransfer', null, true));

        $this->actingAs($customer)->get('/notifikasi')->assertOk()->assertSee('Refund selesai')->assertSee('Tandai semua dibaca');
    }
}
