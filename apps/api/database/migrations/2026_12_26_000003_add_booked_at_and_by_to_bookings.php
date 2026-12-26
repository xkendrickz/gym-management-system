<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A class booking knows when it was made, so it can be cancelled shortly
 * after (BR-14), and every booking knows the kasir who made it for the
 * member (FR-BKG-05).
 *
 * Only adds nullable columns; no data changes. NULL in id_pegawai means the
 * member booked it, and in dibooking_pada that it is from before this change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_kelas', function (Blueprint $table) {
            $table->timestamp('dibooking_pada')->nullable();
            $table->foreignId('id_pegawai')->nullable()->constrained('pegawai', 'id_pegawai')->restrictOnDelete();
            $table->index('id_pegawai');
        });
        Schema::table('booking_gym', function (Blueprint $table) {
            $table->foreignId('id_pegawai')->nullable()->constrained('pegawai', 'id_pegawai')->restrictOnDelete();
            $table->index('id_pegawai');
        });
        $this->restorePartialIndexes();
    }

    public function down(): void
    {
        Schema::table('booking_kelas', function (Blueprint $table) {
            $table->dropForeign(['id_pegawai']);
            $table->dropIndex(['id_pegawai']);
            $table->dropColumn(['dibooking_pada', 'id_pegawai']);
        });
        Schema::table('booking_gym', function (Blueprint $table) {
            $table->dropForeign(['id_pegawai']);
            $table->dropIndex(['id_pegawai']);
            $table->dropColumn('id_pegawai');
        });
        $this->restorePartialIndexes();
    }

    /**
     * SQLite rebuilds a table to change its foreign keys and loses the WHERE
     * of partial indexes, so put them back as they were.
     */
    private function restorePartialIndexes(): void
    {
        DB::statement('DROP INDEX IF EXISTS booking_gym_member_tanggal_active');
        DB::statement('CREATE UNIQUE INDEX booking_gym_member_tanggal_active
            ON booking_gym (id_member, tanggal) WHERE status <> 2');
        DB::statement('DROP INDEX IF EXISTS booking_kelas_member_jadwal_active');
        DB::statement('CREATE UNIQUE INDEX booking_kelas_member_jadwal_active
            ON booking_kelas (id_member, id_jadwal_harian) WHERE status IN (0, 1)');
    }
};
