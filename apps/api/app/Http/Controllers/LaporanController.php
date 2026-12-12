<?php

namespace App\Http\Controllers;

use App\Services\ReportService;

class LaporanController extends Controller
{
    public function __construct(private ReportService $reports)
    {
    }

    /**
     * Refuse a month or year that is not a number in range, so a bad link
     * answers 422 instead of an empty report or a server error.
     */
    private function period($bulan, $tahun = null): void
    {
        $ok = ctype_digit((string) $tahun) && (int) $tahun >= 2000 && (int) $tahun <= 2100
            && ($bulan === null || (ctype_digit((string) $bulan) && (int) $bulan >= 1 && (int) $bulan <= 12));

        if (!$ok) {
            abort(response()->json(['message' => 'Periode laporan tidak valid.'], 422));
        }
    }

    /**
     * A report's rows as data and its period, totals and print date as meta.
     */
    private function report(array $report)
    {
        return $this->ok($report['data'], 'Laporan', 200, $report['meta'] ?? null);
    }

    public function dropdownPendapatan()
    {
        return $this->report($this->reports->revenueYears());
    }

    public function laporanPendapatan($tahun)
    {
        $this->period(null, $tahun);
        return $this->report($this->reports->revenue((int) $tahun));
    }

    public function dropdownAktivitasGym()
    {
        return $this->report($this->reports->gymPeriods());
    }

    public function laporanAktivitasGym($bulan, $tahun)
    {
        $this->period($bulan, $tahun);
        return $this->report($this->reports->gymActivity((int) $bulan, (int) $tahun));
    }

    public function dropdownAktivitasKelas()
    {
        return $this->report($this->reports->classPeriods());
    }

    public function laporanAktivitasKelas($bulan, $tahun)
    {
        $this->period($bulan, $tahun);
        return $this->report($this->reports->classActivity((int) $bulan, (int) $tahun));
    }

    public function laporanKinerjaInstruktur($bulan, $tahun)
    {
        $this->period($bulan, $tahun);
        return $this->report($this->reports->instructorPerformance((int) $bulan, (int) $tahun));
    }
}
