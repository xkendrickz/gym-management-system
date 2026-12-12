<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * Insert a session, copying the class, instructor and time from its
     * weekly slot unless the row gives them, as ScheduleService does.
     */
    protected function insertSession(array $row, ?string $key = 'id_jadwal_harian'): int
    {
        $slot = DB::table('jadwal_umum')->where('id_jadwal_umum', $row['id_jadwal_umum'])->first();

        return DB::table('jadwal_harian')->insertGetId($row + [
            'id_kelas'      => $slot->id_kelas,
            'id_instruktur' => $slot->id_instruktur,
            'jam'           => $slot->jam,
        ], $key);
    }
}
