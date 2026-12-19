<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the columns lists, reports and joins filter on.
 *
 * Postgres does not index a foreign key column by itself, so every join on
 * it and every delete of a parent row (the keys are ON DELETE RESTRICT)
 * read the whole child table. The existing unique indexes on bookings are
 * partial (active bookings only) and do not serve history or reports.
 * Only adds indexes; no data changes.
 */
return new class extends Migration
{
    private const INDEXES = [
        'booking_gym'         => [['id_member', 'tanggal'], ['tanggal', 'status']],
        'booking_kelas'       => [['id_member'], ['id_jadwal_harian', 'status'], ['id_deposit_paket']],
        'jadwal_harian'       => [['hari'], ['id_kelas'], ['id_instruktur'], ['id_instruktur_pengganti']],
        'jadwal_umum'         => [['id_kelas'], ['id_instruktur']],
        'aktivasi'            => [['id_member'], ['tanggal_aktivasi'], ['id_pegawai']],
        'deposit_reguler'     => [['id_member'], ['tanggal'], ['id_pegawai']],
        'deposit_paket'       => [['id_member', 'id_kelas', 'berlaku_sampai'], ['id_kelas'], ['tanggal'], ['berlaku_sampai'], ['id_pegawai']],
        'izin'                => [['id_instruktur'], ['id_jadwal_harian'], ['tanggal_izin'], ['decided_by']],
        'presensi_instruktur' => [['id_instruktur']],
        'presensi_kelas'      => [['tanggal']],
        'presensi_gym'        => [['id_pegawai']],
        'member'              => [['masa_aktif']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $t) use ($indexes) {
                foreach ($indexes as $columns) {
                    $t->index($columns);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $t) use ($indexes) {
                foreach ($indexes as $columns) {
                    $t->dropIndex($columns);
                }
            });
        }
    }
};
