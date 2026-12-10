<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Tests wipe their database, so they stop before touching any other one. A config cache
     * built while they run (php artisan optimize) would silently point them at the real one.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        if (! $app->environment('testing') || $app['config']->get('database.default') !== 'sqlite') {
            throw new RuntimeException('Tests may only use the SQLite test database. Run "php artisan config:clear" and try again.');
        }

        return $app;
    }
}
