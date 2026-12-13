<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Money and attendance history is never deleted (NFR-DAT-01, NFR-DAT-02).
 *
 * Touches live data:
 * - Every foreign key that deleted child rows (cascade) now refuses the
 *   delete instead. People, classes and weekly slots get deleted_at and are
 *   soft-deleted by the API, so their transactions stay.
 * - presensi_instruktur gets the instructor who taught and terlambat_menit,
 *   computed for existing rows from mulai_kelas and the class time. If a
 *   session has two attendance rows, only the first is kept.
 * - instruktur.waktu_terlambat (a running total that Reset set to 0) is
 *   dropped: monthly lateness is the sum of terlambat_menit.
 * - presensi_kelas gets the amounts its receipt prints. Existing rows are
 *   filled with today's values, the best available.
 * - presensi_gym.tanggal and presensi_kelas.tanggal become timestamps
 *   (existing dates keep 00:00), and presensi_gym records the kasir who
 *   checked the member in (NULL for existing rows).
 * - If a booking has two attendance receipts (only possible when two
 *   requests raced), the first is kept and the copies are deleted.
 * - The departemen and proyeks tables, left over from another project and
 *   unused by any route, are dropped with their rows.
 */
return new class extends Migration
{
    /** [table, column, referenced table, referenced key] */
    private const FOREIGN_KEYS = [
        ['jadwal_umum', 'id_instruktur', 'instruktur', 'id_instruktur'],
        ['jadwal_umum', 'id_kelas', 'kelas', 'id_kelas'],
        ['jadwal_harian', 'id_jadwal_umum', 'jadwal_umum', 'id_jadwal_umum'],
        ['booking_gym', 'id_member', 'member', 'id_member'],
        ['booking_kelas', 'id_member', 'member', 'id_member'],
        ['booking_kelas', 'id_jadwal_harian', 'jadwal_harian', 'id_jadwal_harian'],
        ['aktivasi', 'id_member', 'member', 'id_member'],
        ['aktivasi', 'id_pegawai', 'pegawai', 'id_pegawai'],
        ['deposit_reguler', 'id_member', 'member', 'id_member'],
        ['deposit_reguler', 'id_pegawai', 'pegawai', 'id_pegawai'],
        ['deposit_paket', 'id_member', 'member', 'id_member'],
        ['deposit_paket', 'id_pegawai', 'pegawai', 'id_pegawai'],
        ['deposit_paket', 'id_kelas', 'kelas', 'id_kelas'],
        ['izin', 'id_instruktur', 'instruktur', 'id_instruktur'],
        ['izin', 'id_jadwal_harian', 'jadwal_harian', 'id_jadwal_harian'],
        ['presensi_gym', 'id_booking_gym', 'booking_gym', 'id_booking_gym'],
        ['presensi_instruktur', 'id_jadwal_harian', 'jadwal_harian', 'id_jadwal_harian'],
        ['presensi_kelas', 'id_booking_kelas', 'booking_kelas', 'id_booking_kelas'],
    ];

    public function up(): void
    {
        foreach (['pegawai', 'member', 'instruktur', 'kelas', 'jadwal_umum'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->softDeletes());
        }

        foreach (self::FOREIGN_KEYS as [$table, $column, $on, $key]) {
            Schema::table($table, function (Blueprint $t) use ($column, $on, $key) {
                $t->dropForeign([$column]);
                $t->foreign($column)->references($key)->on($on)->restrictOnDelete();
            });
        }

        // SQLite rebuilds a table to change its foreign keys and loses the
        // WHERE of partial indexes, so put them back as they were
        DB::statement('DROP INDEX IF EXISTS booking_gym_member_tanggal_active');
        DB::statement('CREATE UNIQUE INDEX booking_gym_member_tanggal_active
            ON booking_gym (id_member, tanggal) WHERE status <> 2');
        DB::statement('DROP INDEX IF EXISTS booking_kelas_member_jadwal_active');
        DB::statement('CREATE UNIQUE INDEX booking_kelas_member_jadwal_active
            ON booking_kelas (id_member, id_jadwal_harian) WHERE status IN (0, 1)');

        $this->instructorAttendance();
        $this->classReceipts();
        $this->gymCheckIns();

        Schema::dropIfExists('proyeks');
        Schema::dropIfExists('departemen');
    }

    private function instructorAttendance(): void
    {
        Schema::table('presensi_instruktur', function (Blueprint $t) {
            $t->unsignedBigInteger('id_instruktur')->nullable();
            $t->unsignedInteger('terlambat_menit')->default(0);
            $t->foreign('id_instruktur')->references('id_instruktur')->on('instruktur')->restrictOnDelete();
        });

        $rows = DB::table('presensi_instruktur')
            ->join('jadwal_harian', 'jadwal_harian.id_jadwal_harian', '=', 'presensi_instruktur.id_jadwal_harian')
            ->join('jadwal_umum', 'jadwal_umum.id_jadwal_umum', '=', 'jadwal_harian.id_jadwal_umum')
            ->select('presensi_instruktur.*', 'jadwal_harian.hari', 'jadwal_harian.status',
                'jadwal_harian.id_instruktur_pengganti', 'jadwal_umum.jam', 'jadwal_umum.id_instruktur as dijadwalkan')
            ->orderBy('presensi_instruktur.id_presensi_instruktur')
            ->get();

        $seen = [];
        foreach ($rows as $row) {
            if (isset($seen[$row->id_jadwal_harian])) {
                DB::table('presensi_instruktur')->where('id_presensi_instruktur', $row->id_presensi_instruktur)->delete();

                continue;
            }
            $seen[$row->id_jadwal_harian] = true;

            $teacher = (int) $row->status === 2 && $row->id_instruktur_pengganti ? $row->id_instruktur_pengganti : $row->dijadwalkan;
            $late = 0;
            if ($row->mulai_kelas) {
                $scheduled = Carbon::parse(Carbon::parse($row->hari)->toDateString() . ' ' . $row->jam);
                $start = Carbon::parse($row->mulai_kelas);
                $late = $start->gt($scheduled) ? (int) $scheduled->diffInMinutes($start) : 0;
            }

            DB::table('presensi_instruktur')->where('id_presensi_instruktur', $row->id_presensi_instruktur)
                ->update(['id_instruktur' => $teacher, 'terlambat_menit' => $late]);
        }

        Schema::table('presensi_instruktur', function (Blueprint $t) {
            $t->unique('id_jadwal_harian');
        });

        Schema::table('instruktur', fn (Blueprint $t) => $t->dropColumn('waktu_terlambat'));
    }

    private function classReceipts(): void
    {
        Schema::table('presensi_kelas', function (Blueprint $t) {
            $t->decimal('harga', 15, 2)->default(0);
            $t->decimal('sisa_deposit_reguler', 15, 2)->nullable();
            $t->integer('sisa_paket')->nullable();
            $t->date('berlaku_sampai')->nullable();
        });

        $rows = DB::table('presensi_kelas')
            ->join('booking_kelas', 'booking_kelas.id_booking_kelas', '=', 'presensi_kelas.id_booking_kelas')
            ->join('member', 'member.id_member', '=', 'booking_kelas.id_member')
            ->join('jadwal_harian', 'jadwal_harian.id_jadwal_harian', '=', 'booking_kelas.id_jadwal_harian')
            ->join('jadwal_umum', 'jadwal_umum.id_jadwal_umum', '=', 'jadwal_harian.id_jadwal_umum')
            ->select('presensi_kelas.id_presensi_kelas', 'booking_kelas.jenis', 'booking_kelas.harga',
                'booking_kelas.id_deposit_paket', 'booking_kelas.id_member', 'member.sisa_deposit_reguler',
                'jadwal_umum.id_kelas')
            ->get();

        foreach ($rows as $row) {
            $paket = null;
            if ($row->jenis === 'paket') {
                $paket = DB::table('deposit_paket')
                    ->when($row->id_deposit_paket,
                        fn ($q) => $q->where('id_deposit_paket', $row->id_deposit_paket),
                        fn ($q) => $q->where('id_member', $row->id_member)->where('id_kelas', $row->id_kelas)->orderByDesc('berlaku_sampai'))
                    ->first();
            }

            DB::table('presensi_kelas')->where('id_presensi_kelas', $row->id_presensi_kelas)->update([
                'harga'                => $row->harga,
                'sisa_deposit_reguler' => $row->jenis === 'reguler' ? $row->sisa_deposit_reguler : null,
                'sisa_paket'           => $paket?->jumlah_deposit_paket,
                'berlaku_sampai'       => $paket?->berlaku_sampai,
            ]);
        }

        $this->toTimestamp('presensi_kelas');
        $this->keepFirst('presensi_kelas', 'id_booking_kelas', 'id_presensi_kelas');
        Schema::table('presensi_kelas', fn (Blueprint $t) => $t->unique('id_booking_kelas'));
    }

    private function toTimestamp(string $table): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN tanggal TYPE timestamp(0) without time zone USING tanggal::timestamp");
        } else {
            Schema::table($table, fn (Blueprint $t) => $t->dateTime('tanggal')->change());
        }
    }

    private function gymCheckIns(): void
    {
        $this->toTimestamp('presensi_gym');

        $this->keepFirst('presensi_gym', 'id_booking_gym', 'id_presensi_gym');

        Schema::table('presensi_gym', function (Blueprint $t) {
            $t->unsignedBigInteger('id_pegawai')->nullable();
            $t->foreign('id_pegawai')->references('id_pegawai')->on('pegawai')->restrictOnDelete();
            $t->unique('id_booking_gym');
        });
    }

    /**
     * A booking was checked in twice only if two requests raced. Keep the
     * first receipt and delete the copies, so a unique key can hold.
     */
    private function keepFirst(string $table, string $column, string $key): void
    {
        $dups = DB::table($table)->select($column, DB::raw("MIN({$key}) as keep_id"))
            ->groupBy($column)->havingRaw('COUNT(*) > 1')->get();

        foreach ($dups as $dup) {
            DB::table($table)->where($column, $dup->{$column})->where($key, '!=', $dup->keep_id)->delete();
        }
    }

    public function down(): void
    {
        // Restoring cascades and dropped data is not supported: restore the
        // backup taken before deploying instead.
        throw new RuntimeException('This migration cannot be rolled back. Restore the pre-deploy database backup.');
    }
};
