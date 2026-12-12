<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use App\Models\Aktivasi;
use App\Models\DepositKelas;
use App\Models\DepositReguler;
use App\Models\Instruktur;
use App\Models\BookingGym;
use App\Models\JadwalHarian;
use Carbon\Carbon;
use App\Services\BookingService;
use App\Services\LeaveService;
use App\Services\ScheduleService;

class LaporanController extends Controller
{
    public function dropdownPendapatan()
    {
        $years = collect()
            ->merge(Aktivasi::pluck('tanggal_aktivasi')->map(fn ($t) => Carbon::parse($t)->year))
            ->merge(DepositReguler::pluck('tanggal')->map(fn ($t) => Carbon::parse($t)->year))
            ->merge(DepositKelas::pluck('tanggal')->map(fn ($t) => Carbon::parse($t)->year))
            ->unique()
            ->sort()
            ->values();

        return response()->json(['data' => $years]);
    }

    /**
     * Month name in Indonesian, e.g. "Januari" (NFR-USE-01).
     */
    private function namaBulan(int $tahun, int $bulan): string
    {
        return Carbon::createFromDate($tahun, $bulan, 1)->locale('id')->translatedFormat('F');
    }

    private function tanggalCetak(): string
    {
        return now()->locale('id')->translatedFormat('d F Y');
    }

    /**
     * First and last day of a month, for range filters that use indexes.
     *
     * @return array{0:string,1:string}
     */
    private function range(int $tahun, int $bulan): array
    {
        $start = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth();
        return [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()];
    }

    /**
     * Revenue per month (FR-RPT-01): aktivasi, class packages and regular
     * top-ups (the amount paid, without the bonus).
     */
    public function laporanPendapatan($tahun)
    {
        $tahun = (int) $tahun;
        $monthlyData  = [];
        $totalTahunan = 0;

        for ($month = 1; $month <= 12; $month++) {
            [$from, $to] = $this->range($tahun, $month);

            $totalAktivasi = (float) Aktivasi::whereBetween('tanggal_aktivasi', [$from, $to])->sum('harga');
            $totalDepositPaket = (float) DepositKelas::whereBetween('tanggal', [$from, $to])->sum('harga');
            $totalDepositReguler = (float) DepositReguler::whereBetween('tanggal', [$from, $to])->sum('deposit');

            $totalDeposit  = $totalDepositPaket + $totalDepositReguler;
            $totalBulanan  = $totalAktivasi + $totalDeposit;
            $totalTahunan += $totalBulanan;

            $monthlyData[] = [
                'bulan'           => $month,
                'nama_bulan'      => $this->namaBulan($tahun, $month),
                'total_aktivasi'  => $totalAktivasi,
                'total_deposit'   => $totalDeposit,
                'total_bulanan'   => $totalBulanan,
            ];
        }

        return response()->json([
            'data'          => $monthlyData,
            'total_tahunan' => $totalTahunan,
            'tahun'         => $tahun,
            'tanggal'       => $this->tanggalCetak(),
        ]);
    }

    public function dropdownAktivitasGym()
    {
        return response()->json([
            'data' => [
                'months' => $this->distinctParts(BookingGym::pluck('tanggal'), 'month'),
                'years'  => $this->distinctParts(BookingGym::pluck('tanggal'), 'year'),
            ],
        ]);
    }

    /**
     * Gym check-ins per day (FR-RPT-02): members who came, not bookings.
     */
    public function laporanAktivitasGym($bulan, $tahun)
    {
        [$from, $to] = $this->range((int) $tahun, (int) $bulan);

        $data = BookingGym::select('tanggal', DB::raw('COUNT(id_member) as jumlah_member'))
            ->whereBetween('tanggal', [$from, $to])
            ->where('status', BookingService::GYM_ATTENDED)
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get()
            ->map(fn ($row) => [
                'tanggal'       => Carbon::parse($row->tanggal)->locale('id')->translatedFormat('j F Y'),
                'jumlah_member' => (int) $row->jumlah_member,
            ]);

        return response()->json([
            'data'    => $data,
            'total'   => $data->sum('jumlah_member'),
            'bulan'   => $this->namaBulan((int) $tahun, (int) $bulan),
            'tahun'   => (int) $tahun,
            'tanggal' => $this->tanggalCetak(),
        ]);
    }

    public function dropdownAktivitasKelas()
    {
        return response()->json([
            'data' => [
                'months' => $this->distinctParts(JadwalHarian::pluck('hari'), 'month'),
                'years'  => $this->distinctParts(JadwalHarian::pluck('hari'), 'year'),
            ],
        ]);
    }

    /**
     * Per class and the instructor who taught (FR-RPT-03): members who
     * attended, and sessions that were Libur.
     */
    public function laporanAktivitasKelas($bulan, $tahun)
    {
        [$from, $to] = $this->range((int) $tahun, (int) $bulan);

        $attended = DB::table('booking_kelas')
            ->selectRaw('COUNT(*)')
            ->whereColumn('booking_kelas.id_jadwal_harian', 'jadwal_harian.id_jadwal_harian')
            ->where('booking_kelas.status', BookingService::KELAS_ATTENDED);

        $sessions = DB::table('jadwal_harian')
            ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
            ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
            ->join('instruktur', 'instruktur.id_instruktur', '=', DB::raw(ScheduleService::teacherSql()))
            ->whereBetween('jadwal_harian.hari', [$from, $to])
            ->select('kelas.nama_kelas', 'instruktur.nama_instruktur', 'jadwal_harian.status')
            ->selectSub($attended, 'hadir');

        $data = DB::query()->fromSub($sessions, 's')
            ->select('nama_kelas', 'nama_instruktur')
            ->selectRaw('SUM(hadir) as total_peserta')
            ->selectRaw('SUM(CASE WHEN status = ' . ScheduleService::LIBUR . ' THEN 1 ELSE 0 END) as total_libur')
            ->groupBy('nama_kelas', 'nama_instruktur')
            ->orderBy('nama_kelas')
            ->orderBy('nama_instruktur')
            ->get()
            ->map(function ($row) {
                $row->total_peserta = (int) $row->total_peserta;
                $row->total_libur = (int) $row->total_libur;
                return $row;
            });

        return response()->json([
            'data'    => $data,
            'bulan'   => $this->namaBulan((int) $tahun, (int) $bulan),
            'tahun'   => (int) $tahun,
            'tanggal' => $this->tanggalCetak(),
        ]);
    }

    /**
     * Per instructor (FR-RPT-04): sessions taught, approved leave, and
     * minutes late summed over the month's sessions.
     */
    public function laporanKinerjaInstruktur($bulan, $tahun)
    {
        [$from, $to] = $this->range((int) $tahun, (int) $bulan);

        $hadir = DB::table('presensi_instruktur')
            ->join('jadwal_harian', 'jadwal_harian.id_jadwal_harian', '=', 'presensi_instruktur.id_jadwal_harian')
            ->whereBetween('jadwal_harian.hari', [$from, $to])
            ->groupBy('presensi_instruktur.id_instruktur')
            ->select('presensi_instruktur.id_instruktur',
                DB::raw('COUNT(*) as jumlah_hadir'),
                DB::raw('SUM(presensi_instruktur.terlambat_menit) as waktu_terlambat'))
            ->get()->keyBy('id_instruktur');

        $libur = DB::table('izin')
            ->where('konfirmasi', LeaveService::APPROVED)
            ->whereBetween('tanggal_izin', [$from, $to])
            ->groupBy('id_instruktur')
            ->select('id_instruktur', DB::raw('COUNT(*) as jumlah_libur'))
            ->get()->keyBy('id_instruktur');

        // Everyone who had a session this month, even with nothing to count
        $scheduled = DB::table('jadwal_harian')
            ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
            ->whereBetween('jadwal_harian.hari', [$from, $to])
            ->selectRaw(ScheduleService::teacherSql() . ' as id_instruktur')
            ->distinct()
            ->pluck('id_instruktur');

        $ids = $hadir->keys()->merge($libur->keys())->merge($scheduled)->unique()->values();

        $data = Instruktur::withTrashed()
            ->whereIn('id_instruktur', $ids)
            ->orderBy('nama_instruktur')
            ->get()
            ->map(fn ($i) => [
                'nama_instruktur' => $i->nama_instruktur,
                'jumlah_hadir'    => (int) ($hadir[$i->id_instruktur]->jumlah_hadir ?? 0),
                'jumlah_libur'    => (int) ($libur[$i->id_instruktur]->jumlah_libur ?? 0),
                'waktu_terlambat' => (int) ($hadir[$i->id_instruktur]->waktu_terlambat ?? 0),
            ]);

        return response()->json([
            'data'    => $data,
            'bulan'   => $this->namaBulan((int) $tahun, (int) $bulan),
            'tahun'   => (int) $tahun,
            'tanggal' => $this->tanggalCetak(),
        ]);
    }

    /**
     * Distinct month or year numbers from a list of dates, in the
     * [{month: n}] / [{year: n}] shape the web dropdowns expect.
     * Done in PHP so it works on every database driver.
     */
    private function distinctParts($dates, string $part)
    {
        return collect($dates)
            ->filter()
            ->map(fn ($d) => (int) Carbon::parse($d)->{$part})
            ->unique()
            ->sort()
            ->values()
            ->map(fn ($n) => [$part => $n]);
    }
}