<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Guard: tes tidak boleh pernah menyentuh database produksi.
     *
     * bootstrap/cache/config.php sempat membuat `artisan test` berjalan dengan
     * APP_ENV=production dan menulis ke kantin_production. RefreshDatabase
     * mem-migrate-fresh database, jadi salah target = data produksi hilang.
     */
    protected function setUpTraits()
    {
        $database = (string) config('database.connections.' . config('database.default') . '.database');

        if (str_contains(strtolower($database), 'production')) {
            $this->fail(
                'Bahan bakar salah: tes menunjuk database "' . $database . '". '
                . 'Database produksi tidak boleh dipakai untuk tes.'
            );
        }

        if (app()->environment('production')) {
            $this->fail('APP_ENV masih "production" saat menjalankan tes.');
        }

        return parent::setUpTraits();
    }
}
