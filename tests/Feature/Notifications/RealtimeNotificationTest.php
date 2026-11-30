<?php

namespace Tests\Feature\Notifications;

use App\Models\Conversation;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Support\Notify;
use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Contracts\Broadcasting\Broadcaster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\BroadcastNotificationCreated;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Mockery;
use Pusher\Pusher;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RealtimeNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_stored_notification_is_broadcast_to_the_recipient_immediately(): void
    {
        $recipient = User::factory()->create();
        Event::fake([BroadcastNotificationCreated::class]);

        DB::transaction(function () use ($recipient) {
            Notify::user($recipient, new SystemNotification('test', 'Pesanan', 'Sudah selesai', '/akun'));
            Event::assertNotDispatched(BroadcastNotificationCreated::class);
        });

        $stored = $recipient->notifications()->sole();
        Event::assertDispatchedTimes(BroadcastNotificationCreated::class, 1);
        Event::assertDispatched(BroadcastNotificationCreated::class, fn ($event) =>
            array_map('strval', $event->broadcastOn()) === ['private-App.Models.User.' . $recipient->id]
            && $event->connection === 'sync'
            && $event->broadcastWith() === [
                'id' => $stored->id,
                'title' => 'Pesanan',
                'body' => 'Sudah selesai',
                'url' => '/akun',
                'created_at' => $stored->created_at->toISOString(),
                'read' => false,
                'unread_count' => 1,
                'type' => SystemNotification::class,
            ]
        );
    }

    public function test_broadcast_failure_is_logged_and_database_delivery_survives(): void
    {
        $recipient = User::factory()->create();
        Log::spy();
        $broadcaster = Mockery::mock(Broadcaster::class);
        $broadcaster->shouldReceive('broadcast')->once()->andThrow(new RuntimeException('Reverb unavailable'));
        Broadcast::extend('broken-reverb', fn () => $broadcaster);
        config([
            'broadcasting.default' => 'broken-reverb',
            'broadcasting.connections.broken-reverb' => ['driver' => 'broken-reverb'],
        ]);

        $recipient->notifyNow(new SystemNotification('test', 'Tetap tersimpan', 'Isi'), ['database']);

        $stored = $recipient->notifications()->sole();
        $this->assertSame('Tetap tersimpan', $stored->data['title']);
        Log::shouldHaveReceived('warning')->once()->with('Gagal menyiarkan notifikasi', [
            'user_id' => $recipient->id,
            'notification_id' => $stored->id,
            'exception_type' => RuntimeException::class,
        ]);
    }

    public function test_summary_only_returns_five_latest_items_and_counts_for_the_signed_in_user(): void
    {
        [$viewer, $other] = User::factory()->count(2)->create();
        for ($number = 1; $number <= 6; $number++) {
            $this->travel(1)->seconds();
            Notify::user($viewer, new SystemNotification('test', 'Notifikasi ' . $number, 'Isi', '/akun'));
        }
        $latest = $viewer->notifications()->firstOrFail();
        $latest->markAsRead();
        Notify::user($other, new SystemNotification('test', 'Milik orang lain', 'Privat'));

        Conversation::forSupport($viewer)->messages()->create(['user_id' => $other->id, 'body' => 'Masuk']);
        Conversation::forSupport($viewer)->messages()->create(['user_id' => $viewer->id, 'body' => 'Balasan']);
        Conversation::forSupport($other)->messages()->create(['user_id' => $viewer->id, 'body' => 'Percakapan lain']);

        $this->actingAs($viewer)->getJson(route('notifications.summary'))
            ->assertOk()
            ->assertJsonPath('unread_count', 5)
            ->assertJsonPath('chat_unread_total', 1)
            ->assertJsonCount(5, 'items')
            ->assertJsonPath('items.0', [
                'id' => $latest->id,
                'title' => 'Notifikasi 6',
                'body' => 'Isi',
                'url' => '/akun',
                'created_at' => $latest->created_at->toISOString(),
                'read' => true,
            ])
            ->assertJsonPath('items.4.title', 'Notifikasi 2')
            ->assertJsonPath('items.4.read', false)
            ->assertJsonMissing(['title' => 'Milik orang lain']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('notifications.summary'))->assertRedirect(route('login'));
    }

    public function test_user_channel_auth_allows_the_recipient_and_rejects_other_users(): void
    {
        [$recipient, $other] = User::factory()->count(2)->create();
        $channels = Broadcast::getChannels();
        $broadcaster = new PusherBroadcaster(new Pusher('test-key', 'test-secret', 'test-app'));
        foreach ($channels as $pattern => $callback) {
            $broadcaster->channel($pattern, $callback);
        }
        Broadcast::extend('test-pusher', fn () => $broadcaster);
        config([
            'broadcasting.default' => 'test-pusher',
            'broadcasting.connections.test-pusher' => ['driver' => 'test-pusher'],
        ]);

        $parameters = ['channel_name' => 'private-App.Models.User.' . $recipient->id, 'socket_id' => '123.456'];

        $this->actingAs($recipient)->postJson('/broadcasting/auth', $parameters)->assertOk()->assertJsonStructure(['auth']);
        $this->actingAs($other)->postJson('/broadcasting/auth', $parameters)->assertForbidden();
    }

    public function test_storefront_and_admin_have_notification_lists_and_live_badges(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('Administrator', 'web'));
        $admin->givePermissionTo(Permission::findOrCreate('read cx/chat', 'web'));

        foreach ([[$customer, '/'], [$admin, route('notifications.index')]] as [$user, $url]) {
            $this->actingAs($user)->get($url)->assertOk()
                ->assertSee('data-notif-count', false)
                ->assertSee('data-notif-list', false)
                ->assertSee('data-chat-total', false);
        }
    }
}
