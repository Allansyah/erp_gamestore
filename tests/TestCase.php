<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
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
