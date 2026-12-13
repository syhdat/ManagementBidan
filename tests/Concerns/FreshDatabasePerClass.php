<?php

namespace Tests\Concerns;

use Illuminate\Foundation\Testing\RefreshDatabaseState;

/**
 * Migrasi ulang database sekali per kelas test (bukan sekali per proses),
 * supaya kelas yang butuh data demo dan yang butuh database kosong tidak saling ganggu.
 */
trait FreshDatabasePerClass
{
    protected static array $migratedClasses = [];

    protected function setUp(): void
    {
        if (! in_array(static::class, self::$migratedClasses, true)) {
            RefreshDatabaseState::$migrated = false;
            self::$migratedClasses[] = static::class;
        }
        parent::setUp();
    }
}
