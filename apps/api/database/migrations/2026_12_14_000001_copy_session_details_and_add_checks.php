<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sessions keep their own class, instructor and time, and the database
 * refuses negative balances (DPPL 3.1, 3.3).
 *
 * Touches live data:
 * - jadwal_harian gets id_kelas, id_instruktur and jam, filled for every
 *   existing session from its weekly slot (also from deleted slots). Until
 *   now a session read them from the weekly slot, so editing the slot moved
 *   sessions that were already generated and booked.
 * - deposit_paket.deposit (5 or 10 sessions paid) becomes an integer.
 * - Postgres only: CHECK constraints keep member.sisa_deposit_reguler,
 *   deposit_paket.jumlah_deposit_paket and kelas.tarif at 0 or more, and an
 *   instructor's selesai_kelas after mulai_kelas. They are added NOT VALID,
 *   so existing rows are not checked and the deploy cannot fail on them;
 *   every new or changed row is.
 */
return new class extends Migration
{
    private const CHECKS = [
        ['member', 'member_sisa_deposit_reguler_not_negative', 'sisa_deposit_reguler >= 0'],
        ['deposit_paket', 'deposit_paket_jumlah_not_negative', 'jumlah_deposit_paket >= 0'],
        ['kelas', 'kelas_tarif_not_negative', 'tarif >= 0'],
        ['presensi_instruktur', 'presensi_instruktur_selesai_after_mulai', 'selesai_kelas > mulai_kelas'],
    ];

    public function up(): void
    {
        Schema::table('jadwal_harian', function (Blueprint $t) {
            $t->foreignId('id_kelas')->nullable()->after('hari')
                ->constrained('kelas', 'id_kelas')->restrictOnDelete();
            $t->foreignId('id_instruktur')->nullable()->after('id_kelas')
                ->constrained('instruktur', 'id_instruktur')->restrictOnDelete();
            $t->time('jam')->nullable()->after('id_instruktur');
        });

        foreach (DB::table('jadwal_umum')->get(['id_jadwal_umum', 'id_kelas', 'id_instruktur', 'jam']) as $slot) {
            DB::table('jadwal_harian')->where('id_jadwal_umum', $slot->id_jadwal_umum)->update([
                'id_kelas'      => $slot->id_kelas,
                'id_instruktur' => $slot->id_instruktur,
                'jam'           => $slot->jam,
            ]);
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE jadwal_harian
                ALTER COLUMN id_kelas SET NOT NULL,
                ALTER COLUMN id_instruktur SET NOT NULL,
                ALTER COLUMN jam SET NOT NULL');
            DB::statement('ALTER TABLE deposit_paket ALTER COLUMN deposit TYPE integer USING deposit::integer');

            foreach (self::CHECKS as [$table, $name, $check]) {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$check}) NOT VALID");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            foreach (self::CHECKS as [$table, $name]) {
                DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$name}");
            }
            DB::statement('ALTER TABLE deposit_paket ALTER COLUMN deposit TYPE numeric(15,2)');
        }

        Schema::table('jadwal_harian', function (Blueprint $t) {
            $t->dropForeign(['id_kelas']);
            $t->dropForeign(['id_instruktur']);
            $t->dropColumn(['id_kelas', 'id_instruktur', 'jam']);
        });
    }
};
