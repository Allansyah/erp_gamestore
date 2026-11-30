<?php

namespace Tests;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    // actingAs represents a completed login. Tests of the actual login flow use HTTP requests.
    public function actingAs(Authenticatable $user, $guard = null)
    {
        if ($user instanceof User && ($guard === null || $guard === 'web')) {
            $this->withSession([
                '2fa_passed' => $user->id,
                'auth.staff_session_version' => $user->staff_session_version,
            ]);
        }

        return parent::actingAs($user, $guard);
    }

    /**
     * Guard: test memakai RefreshDatabase (menghapus isi database).
     * Hentikan test bila database aktif bukan database khusus test.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        if (! preg_match('/_test(ing)?$/', $database)) {
            throw new \RuntimeException(
                "Test dihentikan: database '{$database}' bukan database test (harus berakhiran _test/_testing)."
            );
        }

        return $app;
    }
}
