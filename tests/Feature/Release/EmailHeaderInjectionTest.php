<?php

namespace Tests\Feature\Release;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mitigasi advisory Laravel "CRLF injection in default email rule" (belum ada patch di 11.x):
 * semua input email menolak karakter baris baru.
 */
class EmailHeaderInjectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_inputs_reject_newlines(): void
    {
        $evil = "victim@example.com\r\nBcc: attacker@example.com";

        $this->post('/register', ['name' => 'X', 'email' => $evil, 'password' => 'Password123!', 'password_confirmation' => 'Password123!'])
            ->assertSessionHasErrors('email');
        $this->post('/forgot-password', ['email' => $evil])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $evil, 'password' => 'x'])->assertSessionHasErrors('email');
        $this->assertSame(0, User::count());
    }
}
