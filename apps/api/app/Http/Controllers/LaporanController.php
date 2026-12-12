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

    public function laporanPendapatan($tahun)
    {
        $monthlyData  = [];
        $totalTahunan = 0;

        for ($month = 1; $month <= 12; $month++) {
            $totalAktivasi = Aktivasi::whereYear('tanggal_aktivasi', $tahun)
                ->whereMonth('tanggal_aktivasi', $month)->sum('harga');

            $totalDepositPaket = DepositKelas::whereYear('tanggal', $tahun)
                ->whereMonth('tanggal', $month)->sum('harga');

            $totalDepositReguler = DepositReguler::whereYear('tanggal', $tahun)
                ->whereMonth('tanggal', $month)->sum('deposit');

            $totalDeposit  = $totalDepositPaket + $totalDepositReguler;
            $totalBulanan  = $totalAktivasi + $totalDeposit;
            $totalTahunan += $totalBulanan;

            $monthlyData[] = [
                'nama_bulan'      => Carbon::createFromDate($tahun, $month, 1)->format('F'),
                'total_aktivasi'  => $totalAktivasi,
                'total_deposit'   => $totalDeposit,
                'total_bulanan'   => $totalBulanan,
            ];
        }

        return response()->json([
            'data'          => $monthlyData,
            'total_tahunan' => $totalTahunan,
            'tahun'         => $tahun,
            'tanggal'       => now()->format('d F Y'),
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

    public function laporanAktivitasGym($bulan, $tahun)
    {
        $data = BookingGym::select('tanggal', DB::raw('COUNT(id_member) as jumlah_member'))
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get()
            ->map(fn ($row) => [
                'tanggal'       => Carbon::parse($row->tanggal)->format('j F Y'),
                'jumlah_member' => (int) $row->jumlah_member,
            ]);

        return response()->json([
            'data'    => $data,
            'total'   => $data->sum('jumlah_member'),
            'bulan'   => Carbon::createFromDate($tahun, $bulan, 1)->format('F'),
            'tahun'   => $tahun,
            'tanggal' => now()->format('d F Y'),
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

    public function laporanAktivitasKelas($bulan, $tahun)
    {
        $data = JadwalHarian::select('kelas.nama_kelas', 'instruktur.nama_instruktur')
            ->selectRaw('COUNT(DISTINCT booking_kelas.id_booking_kelas) as total_peserta')
            ->selectRaw('COUNT(DISTINCT izin.id_izin) as total_libur')
            ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
            ->join('instruktur', 'jadwal_umum.id_instruktur', '=', 'instruktur.id_instruktur')
            ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
            ->leftJoin('booking_kelas', 'jadwal_harian.id_jadwal_harian', '=', 'booking_kelas.id_jadwal_harian')
            ->leftJoin('izin', 'jadwal_harian.id_jadwal_harian', '=', 'izin.id_jadwal_harian')
            ->whereYear('jadwal_harian.hari', $tahun)
            ->whereMonth('jadwal_harian.hari', $bulan)
            ->groupBy('kelas.nama_kelas', 'instruktur.nama_instruktur')
            ->orderBy('kelas.nama_kelas')
            ->get();

        return response()->json([
            'data'    => $data,
            'bulan'   => Carbon::createFromDate($tahun, $bulan, 1)->format('F'),
            'tahun'   => $tahun,
            'tanggal' => now()->format('d F Y'),
        ]);
    }

    public function laporanKinerjaInstruktur($bulan, $tahun)
    {
        $data = Instruktur::select('instruktur.nama_instruktur')
            ->selectRaw('COUNT(DISTINCT presensi_instruktur.id_presensi_instruktur) as jumlah_hadir')
            ->selectRaw('COUNT(DISTINCT izin.id_izin) as jumlah_libur')
            ->selectRaw('MAX(instruktur.waktu_terlambat) as waktu_terlambat')
            ->leftJoin('jadwal_umum', 'instruktur.id_instruktur', '=', 'jadwal_umum.id_instruktur')
            ->leftJoin('jadwal_harian', 'jadwal_umum.id_jadwal_umum', '=', 'jadwal_harian.id_jadwal_umum')
            ->leftJoin('presensi_instruktur', 'jadwal_harian.id_jadwal_harian', '=', 'presensi_instruktur.id_jadwal_harian')
            ->leftJoin('izin', 'jadwal_harian.id_jadwal_harian', '=', 'izin.id_jadwal_harian')
            ->whereMonth('jadwal_harian.hari', $bulan)
            ->whereYear('jadwal_harian.hari', $tahun)
            ->groupBy('instruktur.id_instruktur', 'instruktur.nama_instruktur')
            ->get();

        return response()->json([
            'data'    => $data,
            'bulan'   => Carbon::createFromDate($tahun, $bulan, 1)->format('F'),
            'tahun'   => $tahun,
            'tanggal' => now()->format('d F Y'),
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