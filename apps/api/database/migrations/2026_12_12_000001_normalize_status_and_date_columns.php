<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The original schema stored flags and dates as strings (member.status
 * defaulted to 'aktif', jadwal_harian.hari held a date string) while the
 * code compares them to integers and dates. SQLite tolerates that, but
 * Postgres rejects `varchar = integer`, so this migration gives each
 * column the type the code actually uses.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $this->pgToInt('member', 'status', "CASE WHEN status IN ('1', 'aktif', 'true') THEN 1 ELSE 0 END");
            $this->pgToInt('booking_gym', 'status', "CASE WHEN status IN ('1', 'true') THEN 1 ELSE 0 END");
            $this->pgToInt('booking_kelas', 'status', "CASE WHEN status IN ('1', 'true') THEN 1 ELSE 0 END");
            // izin.konfirmasi: 0 = pending, 1 = approved, 2 = rejected
            $this->pgToInt('izin', 'konfirmasi', "CASE WHEN konfirmasi IN ('1', 'true') THEN 1 WHEN konfirmasi = '2' THEN 2 ELSE 0 END");
            // waktu_terlambat: accumulated lateness in minutes
            $this->pgToInt('instruktur', 'waktu_terlambat', 'COALESCE(EXTRACT(EPOCH FROM waktu_terlambat)::int / 60, 0)');
            DB::statement('ALTER TABLE jadwal_harian ALTER COLUMN hari TYPE date USING hari::date');

            return;
        }

        Schema::table('member', fn (Blueprint $t) => $t->unsignedTinyInteger('status')->default(0)->change());
        Schema::table('booking_gym', fn (Blueprint $t) => $t->unsignedTinyInteger('status')->default(0)->change());
        Schema::table('booking_kelas', fn (Blueprint $t) => $t->unsignedTinyInteger('status')->default(0)->change());
        Schema::table('izin', fn (Blueprint $t) => $t->unsignedTinyInteger('konfirmasi')->default(0)->change());
        Schema::table('instruktur', fn (Blueprint $t) => $t->unsignedInteger('waktu_terlambat')->default(0)->change());
        Schema::table('jadwal_harian', fn (Blueprint $t) => $t->date('hari')->change());
    }

    public function down(): void
    {
        // One-way: the old string types were the bug.
    }

    private function pgToInt(string $table, string $column, string $using): void
    {
        DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} DROP DEFAULT");
        DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE smallint USING ({$using})");
        DB::statement("UPDATE {$table} SET {$column} = 0 WHERE {$column} IS NULL");
        DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} SET DEFAULT 0");
        DB::statement("ALTER TABLE {$table} ALTER COLUMN {$column} SET NOT NULL");
    }
};
