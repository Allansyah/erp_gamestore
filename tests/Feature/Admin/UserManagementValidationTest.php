<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->owner = User::factory()->create()->assignRole(Role::findOrCreate('Superuser', 'web'));
    }

    private function invite(array $override = [])
    {
        return $this->actingAs($this->owner)->withSession(['auth.password_confirmed_at' => time()])
            ->postJson(route('user.store'), array_merge([
                'name' => 'Penjoki Baru', 'email' => 'joki.baru@example.test', 'role' => 'Joki',
            ], $override));
    }

    public function test_invalid_inputs_and_roles_are_rejected(): void
    {
        foreach ([
            'email' => 'bukan-email',
            'name' => '',
            'password' => Str::random(20),
        ] as $field => $value) {
            $this->invite([$field => $value])->assertUnprocessable()->assertJsonValidationErrors($field);
        }

        foreach (['Customer', 'Manager', 'Sales', 'Superuser', null] as $role) {
            $this->invite(['role' => $role])->assertUnprocessable()->assertJsonValidationErrors('role');
        }

        $this->assertDatabaseMissing('users', ['email' => 'joki.baru@example.test']);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $this->invite()->assertRedirect(route('user.index'));
        $this->invite()->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertSame(1, User::where('email', 'joki.baru@example.test')->count());
    }

    public function test_invited_admin_sets_a_strong_password_and_verifies_email_using_the_link(): void
    {
        $this->invite(['role' => 'Administrator'])->assertRedirect(route('user.index'));
        $admin = User::where('email', 'joki.baru@example.test')->firstOrFail();
        $this->assertNull($admin->password);
        $this->assertNull($admin->email_verified_at);
        $data = [
            'email' => $admin->email,
            'token' => Notification::sent($admin, ResetPassword::class)->sole()->token,
        ];

        $this->post(route('logout'));
        $weak = Str::lower(Str::random(8)).'1';
        $this->post(route('password.store'), $data + ['password' => $weak, 'password_confirmation' => $weak])
            ->assertSessionHasErrors('password');

        $strong = 'Aa1!'.Str::random(16);
        $this->post(route('password.store'), $data + ['password' => $strong, 'password_confirmation' => $strong])
            ->assertRedirect(route('login'));
        $admin->refresh();
        $this->assertTrue(Hash::check($strong, $admin->password));
        $this->assertTrue($admin->hasVerifiedEmail());
    }
}
