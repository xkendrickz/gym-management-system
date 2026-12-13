<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Tests\TestCase;

class MigrationsTest extends TestCase
{
    /**
     * Migrations run in file name order. A file dated in the future sorts
     * after migrations written before that date, so a database that already
     * ran it and a fresh one would apply them in different orders.
     */
    public function test_no_migration_is_dated_in_the_future()
    {
        // Allow the date of any time zone that has already reached it
        $latest = Carbon::now('Pacific/Kiritimati')->format('Y_m_d');

        $future = [];
        foreach (glob(database_path('migrations/*.php')) as $path) {
            $name = basename($path);
            $this->assertMatchesRegularExpression('/^\d{4}_\d{2}_\d{2}_\d{6}_\w+\.php$/', $name);
            if (substr($name, 0, 10) > $latest) {
                $future[] = $name;
            }
        }

        $this->assertSame([], $future, 'Migrations dated after today');
    }
}
