<?php

namespace App\Services;

use App\Enums\ClassBookingStatus;
use App\Enums\GymBookingStatus;
use App\Enums\LeaveStatus;
use App\Enums\SessionStatus;
use App\Models\Aktivasi;
use App\Models\BookingGym;
use App\Models\DepositKelas;
use App\Models\DepositReguler;
use App\Models\Instruktur;
use App\Models\JadwalHarian;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The four MO reports and the periods their filters offer (FR-RPT).
 * Every amount is a number and every month name is Indonesian.
 */
class ReportService
{
    public function revenueYears(): array
    {
        $dates = collect()
            ->merge(Aktivasi::whereNull('dibatalkan_pada')->distinct()->pluck('tanggal_aktivasi'))
            ->merge(DepositReguler::whereNull('dibatalkan_pada')->distinct()->pluck('tanggal'))
            ->merge(DepositKelas::whereNull('dibatalkan_pada')->distinct()->pluck('tanggal'));

        return ['data' => ['years' => $this->distinctYears($dates)]];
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
     * top-ups (the amount paid, without the bonus). Voided ones don't count.
     */
    public function revenue(int $tahun): array
    {
        $aktivasi = $this->monthlySums(Aktivasi::query(), 'tanggal_aktivasi', 'harga', $tahun);
        $depositPaket = $this->monthlySums(DepositKelas::query(), 'tanggal', 'harga', $tahun);
        $depositReguler = $this->monthlySums(DepositReguler::query(), 'tanggal', 'deposit', $tahun);

        $monthlyData = [];

        for ($month = 1; $month <= 12; $month++) {
            $totalAktivasi = (float) $aktivasi[$month];
            $totalDeposit = (float) ($depositPaket[$month] + $depositReguler[$month]);
            $totalBulanan = $totalAktivasi + $totalDeposit;

            $monthlyData[] = [
                'bulan' => $month,
                'nama_bulan' => $this->namaBulan($tahun, $month),
                'total_aktivasi' => $totalAktivasi,
                'total_deposit' => $totalDeposit,
                'total_bulanan' => $totalBulanan,
            ];
        }

        return [
            'data' => $monthlyData,
            'meta' => [
                'total_tahunan' => (float) array_sum(array_column($monthlyData, 'total_bulanan')),
                'tahun' => $tahun,
                'tanggal' => $this->tanggalCetak(),
            ],
        ];
    }

    /**
     * The sum of $amount per month of a year, keyed 1 to 12, in one query:
     * the database sums per day and PHP adds the days of each month up, so
     * it works on every database driver.
     *
     * @return array<int, float>
     */
    private function monthlySums(Builder $query, string $date, string $amount, int $tahun): array
    {
        $months = array_fill(1, 12, 0.0);

        $query->whereNull('dibatalkan_pada')
            ->whereBetween($date, ["{$tahun}-01-01", "{$tahun}-12-31"])
            ->groupBy($date)
            ->select($date)
            ->selectRaw("SUM({$amount}) as total")
            ->toBase()
            ->get()
            ->each(function ($row) use ($date, &$months) {
                $months[(int) substr((string) $row->{$date}, 5, 2)] += (float) $row->total;
            });

        return $months;
    }

    /**
     * Periods with gym check-ins, which is what the report counts.
     */
    public function gymPeriods(): array
    {
        $dates = BookingGym::where('status', GymBookingStatus::Attended->value)->distinct()->pluck('tanggal');

        return [
            'data' => [
                'months' => $this->distinctMonths($dates),
                'years' => $this->distinctYears($dates),
            ],
        ];
    }

    /**
     * Gym check-ins per day (FR-RPT-02): members who came, not bookings.
     */
    public function gymActivity(int $bulan, int $tahun): array
    {
        [$from, $to] = $this->range((int) $tahun, (int) $bulan);

        $data = BookingGym::select('tanggal', DB::raw('COUNT(id_member) as jumlah_member'))
            ->whereBetween('tanggal', [$from, $to])
            ->where('status', GymBookingStatus::Attended->value)
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->toBase()
            ->get()
            ->map(fn ($row) => [
                'tanggal' => Carbon::parse($row->tanggal)->locale('id')->translatedFormat('j F Y'),
                'jumlah_member' => (int) $row->jumlah_member,
            ]);

        return [
            'data' => $data,
            'meta' => [
                'total' => $data->sum('jumlah_member'),
                'bulan' => $this->namaBulan((int) $tahun, (int) $bulan),
                'tahun' => (int) $tahun,
                'tanggal' => $this->tanggalCetak(),
            ],
        ];
    }

    public function classPeriods(): array
    {
        $dates = JadwalHarian::distinct()->pluck('hari');

        return [
            'data' => [
                'months' => $this->distinctMonths($dates),
                'years' => $this->distinctYears($dates),
            ],
        ];
    }

    /**
     * Per class and the instructor who taught (FR-RPT-03): members who
     * attended, and sessions that were Libur.
     */
    public function classActivity(int $bulan, int $tahun): array
    {
        [$from, $to] = $this->range((int) $tahun, (int) $bulan);

        $attended = DB::table('booking_kelas')
            ->selectRaw('COUNT(*)')
            ->whereColumn('booking_kelas.id_jadwal_harian', 'jadwal_harian.id_jadwal_harian')
            ->where('booking_kelas.status', ClassBookingStatus::Attended->value);

        $sessions = DB::table('jadwal_harian')
            ->join('kelas', 'jadwal_harian.id_kelas', '=', 'kelas.id_kelas')
            ->join('instruktur', 'instruktur.id_instruktur', '=', DB::raw(ScheduleService::teacherSql()))
            ->whereBetween('jadwal_harian.hari', [$from, $to])
            ->select('kelas.nama_kelas', 'instruktur.nama_instruktur', 'jadwal_harian.status')
            ->selectSub($attended, 'hadir');

        $data = DB::query()->fromSub($sessions, 's')
            ->select('nama_kelas', 'nama_instruktur')
            ->selectRaw('SUM(hadir) as total_peserta')
            ->selectRaw('SUM(CASE WHEN status = ' . SessionStatus::Libur->value . ' THEN 1 ELSE 0 END) as total_libur')
            ->groupBy('nama_kelas', 'nama_instruktur')
            ->orderBy('nama_kelas')
            ->orderBy('nama_instruktur')
            ->get()
            ->map(fn ($row) => [
                'nama_kelas' => (string) $row->nama_kelas,
                'nama_instruktur' => (string) $row->nama_instruktur,
                'total_peserta' => (int) $row->total_peserta,
                'total_libur' => (int) $row->total_libur,
            ])
            ->all();

        return [
            'data' => $data,
            'meta' => [
                'bulan' => $this->namaBulan((int) $tahun, (int) $bulan),
                'tahun' => (int) $tahun,
                'tanggal' => $this->tanggalCetak(),
            ],
        ];
    }

    /**
     * Per instructor (FR-RPT-04): sessions taught, approved leave, and
     * minutes late summed over the month's sessions.
     */
    public function instructorPerformance(int $bulan, int $tahun): array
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
            ->where('konfirmasi', LeaveStatus::Approved->value)
            ->whereBetween('tanggal_izin', [$from, $to])
            ->groupBy('id_instruktur')
            ->select('id_instruktur', DB::raw('COUNT(*) as jumlah_libur'))
            ->get()->keyBy('id_instruktur');

        // Everyone who had a session this month, even with nothing to count
        $scheduled = DB::table('jadwal_harian')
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
                'jumlah_hadir' => (int) ($hadir[$i->id_instruktur]->jumlah_hadir ?? 0),
                'jumlah_libur' => (int) ($libur[$i->id_instruktur]->jumlah_libur ?? 0),
                'waktu_terlambat' => (int) ($hadir[$i->id_instruktur]->waktu_terlambat ?? 0),
            ]);

        return [
            'data' => $data,
            'meta' => [
                'bulan' => $this->namaBulan((int) $tahun, (int) $bulan),
                'tahun' => (int) $tahun,
                'tanggal' => $this->tanggalCetak(),
            ],
        ];
    }

    /**
     * The months that have dates, as [{month, nama_bulan}] for the web
     * dropdowns. Done in PHP so it works on every database driver.
     *
     * @return list<array{month: int, nama_bulan: string}>
     */
    private function distinctMonths(iterable $dates): array
    {
        $months = [];
        foreach ($this->distinctParts($dates, 'month') as $n) {
            $months[] = ['month' => (int) $n, 'nama_bulan' => $this->namaBulan(2000, $n)];
        }

        return $months;
    }

    /**
     * The years that have dates, as [{year}].
     *
     * @return list<array{year: int}>
     */
    private function distinctYears(iterable $dates): array
    {
        $years = [];
        foreach ($this->distinctParts($dates, 'year') as $n) {
            $years[] = ['year' => (int) $n];
        }

        return $years;
    }

    /**
     * @return list<int>
     */
    private function distinctParts(iterable $dates, string $part): array
    {
        return collect($dates)
            ->filter()
            ->map(fn ($d) => (int) Carbon::parse($d)->{$part})
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
