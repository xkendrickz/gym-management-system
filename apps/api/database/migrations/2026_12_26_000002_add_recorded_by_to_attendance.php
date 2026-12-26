<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Attendance the MO records, also up to two days late, says who recorded it
 * (FR-ATT-04, FR-ATT-07).
 *
 * Only adds nullable columns; no data changes. NULL in presensi_kelas means
 * the instructor marked the member, and in presensi_instruktur that the row
 * is from before this change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensi_instruktur', function (Blueprint $table) {
            $table->foreignId('id_pegawai')->nullable()->constrained('pegawai', 'id_pegawai')->restrictOnDelete();
            $table->timestamp('dicatat_pada')->nullable();
            $table->index('id_pegawai');
        });
        Schema::table('presensi_kelas', function (Blueprint $table) {
            $table->foreignId('id_pegawai')->nullable()->constrained('pegawai', 'id_pegawai')->restrictOnDelete();
            $table->index('id_pegawai');
        });
    }

    public function down(): void
    {
        Schema::table('presensi_instruktur', function (Blueprint $table) {
            $table->dropForeign(['id_pegawai']);
            $table->dropIndex(['id_pegawai']);
            $table->dropColumn(['id_pegawai', 'dicatat_pada']);
        });
        Schema::table('presensi_kelas', function (Blueprint $table) {
            $table->dropForeign(['id_pegawai']);
            $table->dropIndex(['id_pegawai']);
            $table->dropColumn('id_pegawai');
        });
    }
};
