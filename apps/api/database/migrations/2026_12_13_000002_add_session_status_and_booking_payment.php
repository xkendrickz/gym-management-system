<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sessions get a status and a substitute; class bookings record how they
 * were paid; leave decisions record who decided (FR-SCH, FR-LEV, FR-BKG).
 *
 * Touches live data:
 * - Sessions generated twice for the same weekly slot and date are merged
 *   into the oldest row. Bookings, leave and instructor attendance of the
 *   copies move to it, and then the copies are deleted. A member booked on
 *   two copies keeps one booking and the other is cancelled and refunded.
 * - Sessions with approved leave become Libur (status 1). Their bookings that
 *   were never attended are cancelled (status 3) and refunded: a package
 *   session goes back to the member's latest package for that class, a
 *   regular booking gets the class's current tarif back.
 * - booking_kelas.harga is filled with the class's current tarif for regular
 *   bookings. The price at booking time was not stored, so this is the best
 *   available value.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_harian', function (Blueprint $table) {
            // 0 normal, 1 Libur, 2 Digantikan
            $table->unsignedTinyInteger('status')->default(0);
            $table->unsignedBigInteger('id_instruktur_pengganti')->nullable();
            $table->foreign('id_instruktur_pengganti')->references('id_instruktur')->on('instruktur')->restrictOnDelete();
        });

        Schema::table('booking_kelas', function (Blueprint $table) {
            // status: 0 booked, 1 attended, 2 cancelled by the member, 3 cancelled by Libur
            $table->unsignedBigInteger('id_deposit_paket')->nullable();
            $table->decimal('harga', 15, 2)->default(0);
            $table->foreign('id_deposit_paket')->references('id_deposit_paket')->on('deposit_paket')->restrictOnDelete();
        });

        Schema::table('izin', function (Blueprint $table) {
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->foreign('decided_by')->references('id_pegawai')->on('pegawai')->restrictOnDelete();
        });

        DB::statement("UPDATE booking_kelas SET harga = COALESCE((
            SELECT kelas.tarif FROM jadwal_harian
            JOIN jadwal_umum ON jadwal_umum.id_jadwal_umum = jadwal_harian.id_jadwal_umum
            JOIN kelas ON kelas.id_kelas = jadwal_umum.id_kelas
            WHERE jadwal_harian.id_jadwal_harian = booking_kelas.id_jadwal_harian
        ), 0) WHERE jenis = 'reguler'");

        $this->mergeDuplicateSessions();

        DB::table('jadwal_harian')
            ->whereIn('id_jadwal_harian', DB::table('izin')->where('konfirmasi', 1)->select('id_jadwal_harian'))
            ->update(['status' => 1]);

        $liburBookings = DB::table('booking_kelas')
            ->join('jadwal_harian', 'jadwal_harian.id_jadwal_harian', '=', 'booking_kelas.id_jadwal_harian')
            ->where('jadwal_harian.status', 1)
            ->where('booking_kelas.status', 0)
            ->pluck('booking_kelas.id_booking_kelas');

        foreach ($liburBookings as $id) {
            $this->refund($id, 3);
        }

        Schema::table('jadwal_harian', function (Blueprint $table) {
            $table->unique(['id_jadwal_umum', 'hari'], 'jadwal_harian_umum_hari_unique');
        });

        DB::statement('CREATE UNIQUE INDEX booking_kelas_member_jadwal_active
            ON booking_kelas (id_member, id_jadwal_harian) WHERE status IN (0, 1)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS booking_kelas_member_jadwal_active');

        Schema::table('jadwal_harian', function (Blueprint $table) {
            $table->dropUnique('jadwal_harian_umum_hari_unique');
            $table->dropForeign(['id_instruktur_pengganti']);
        });
        Schema::table('jadwal_harian', function (Blueprint $table) {
            $table->dropColumn(['status', 'id_instruktur_pengganti']);
        });

        Schema::table('booking_kelas', function (Blueprint $table) {
            $table->dropForeign(['id_deposit_paket']);
        });
        Schema::table('booking_kelas', function (Blueprint $table) {
            $table->dropColumn(['id_deposit_paket', 'harga']);
        });

        Schema::table('izin', function (Blueprint $table) {
            $table->dropForeign(['decided_by']);
        });
        Schema::table('izin', function (Blueprint $table) {
            $table->dropColumn(['decided_by', 'decided_at']);
        });
    }

    private function mergeDuplicateSessions(): void
    {
        $groups = DB::table('jadwal_harian')
            ->select('id_jadwal_umum', 'hari', DB::raw('MIN(id_jadwal_harian) as keep_id'))
            ->groupBy('id_jadwal_umum', 'hari')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($groups as $group) {
            $copies = DB::table('jadwal_harian')
                ->where('id_jadwal_umum', $group->id_jadwal_umum)
                ->where('hari', $group->hari)
                ->where('id_jadwal_harian', '!=', $group->keep_id)
                ->pluck('id_jadwal_harian');

            DB::table('booking_kelas')->whereIn('id_jadwal_harian', $copies)->update(['id_jadwal_harian' => $group->keep_id]);
            DB::table('izin')->whereIn('id_jadwal_harian', $copies)->update(['id_jadwal_harian' => $group->keep_id]);

            // One instructor attendance per session: keep the first
            $presensi = DB::table('presensi_instruktur')
                ->whereIn('id_jadwal_harian', $copies->concat([$group->keep_id])->all())
                ->orderBy('id_presensi_instruktur')
                ->pluck('id_presensi_instruktur');
            if ($presensi->isNotEmpty()) {
                DB::table('presensi_instruktur')->whereIn('id_presensi_instruktur', $presensi->slice(1)->all())->delete();
                DB::table('presensi_instruktur')->where('id_presensi_instruktur', $presensi->first())
                    ->update(['id_jadwal_harian' => $group->keep_id]);
            }

            // A member booked on two copies keeps one booking (an attended one if any)
            $doubles = DB::table('booking_kelas')
                ->where('id_jadwal_harian', $group->keep_id)
                ->whereIn('status', [0, 1])
                ->select('id_member')
                ->groupBy('id_member')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('id_member');

            foreach ($doubles as $idMember) {
                $ids = DB::table('booking_kelas')
                    ->where('id_jadwal_harian', $group->keep_id)
                    ->where('id_member', $idMember)
                    ->whereIn('status', [0, 1])
                    ->orderByDesc('status')
                    ->orderBy('id_booking_kelas')
                    ->pluck('id_booking_kelas');

                foreach ($ids->slice(1) as $id) {
                    $status = DB::table('booking_kelas')->where('id_booking_kelas', $id)->value('status');
                    if ((int) $status === 0) {
                        $this->refund($id, 2);
                    }
                }
            }

            DB::table('jadwal_harian')->whereIn('id_jadwal_harian', $copies->all())->delete();
        }
    }

    /**
     * Cancel a legacy booking and give back what it cost.
     */
    private function refund(int $idBooking, int $status): void
    {
        $booking = DB::table('booking_kelas')
            ->join('jadwal_harian', 'jadwal_harian.id_jadwal_harian', '=', 'booking_kelas.id_jadwal_harian')
            ->join('jadwal_umum', 'jadwal_umum.id_jadwal_umum', '=', 'jadwal_harian.id_jadwal_umum')
            ->where('booking_kelas.id_booking_kelas', $idBooking)
            ->select('booking_kelas.*', 'jadwal_umum.id_kelas')
            ->first();

        if ($booking->jenis === 'paket') {
            $paket = DB::table('deposit_paket')
                ->where('id_member', $booking->id_member)
                ->where('id_kelas', $booking->id_kelas)
                ->orderByDesc('berlaku_sampai')
                ->first();
            if ($paket) {
                DB::table('deposit_paket')->where('id_deposit_paket', $paket->id_deposit_paket)
                    ->increment('jumlah_deposit_paket');
            }
        } elseif ((float) $booking->harga > 0) {
            DB::table('member')->where('id_member', $booking->id_member)
                ->increment('sisa_deposit_reguler', $booking->harga);
        }

        DB::table('booking_kelas')->where('id_booking_kelas', $idBooking)->update(['status' => $status]);
    }
};
