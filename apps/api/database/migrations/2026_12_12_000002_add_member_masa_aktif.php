<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Membership lifecycle (FR-MEM, FR-EXP).
 *
 * Touches live data:
 * - member.masa_aktif is new and is filled from each member's latest
 *   aktivasi.masa_aktif. Members without an aktivasi keep NULL.
 * - member.sisa_deposit_paket is dropped. It was one total for all classes
 *   and is now read from deposit_paket (usable packages per class).
 * - booking_gym gets one active booking per member per day. If a member has
 *   two unattended bookings on the same day, every one but the first is
 *   marked cancelled (status 2). No row is deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member', function (Blueprint $table) {
            $table->date('masa_aktif')->nullable();
        });

        DB::statement('UPDATE member SET masa_aktif = (
            SELECT MAX(aktivasi.masa_aktif) FROM aktivasi WHERE aktivasi.id_member = member.id_member
        )');

        Schema::table('member', function (Blueprint $table) {
            $table->dropColumn('sisa_deposit_paket');
        });

        // booking_gym.status: 0 booked, 1 attended, 2 cancelled
        $duplicates = DB::table('booking_gym')
            ->select('id_member', 'tanggal')
            ->where('status', '!=', 2)
            ->groupBy('id_member', 'tanggal')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $dup) {
            $rows = DB::table('booking_gym')
                ->where('id_member', $dup->id_member)
                ->where('tanggal', $dup->tanggal)
                ->where('status', '!=', 2)
                ->orderByDesc('status') // keep an attended booking if there is one
                ->orderBy('id_booking_gym')
                ->pluck('id_booking_gym');

            DB::table('booking_gym')
                ->whereIn('id_booking_gym', $rows->slice(1)->all())
                ->where('status', 0)
                ->update(['status' => 2]);
        }

        // Both Postgres and SQLite support partial indexes
        DB::statement('CREATE UNIQUE INDEX booking_gym_member_tanggal_active
            ON booking_gym (id_member, tanggal) WHERE status <> 2');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS booking_gym_member_tanggal_active');

        Schema::table('member', function (Blueprint $table) {
            $table->decimal('sisa_deposit_paket', 15, 2)->default(0);
        });

        Schema::table('member', function (Blueprint $table) {
            $table->dropColumn('masa_aktif');
        });
    }
};
