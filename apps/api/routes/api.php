<?php

use App\Http\Controllers\AktivasiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingGymController;
use App\Http\Controllers\BookingKelasController;
use App\Http\Controllers\DepositKelasController;
use App\Http\Controllers\DepositRegulerController;
use App\Http\Controllers\ExpiryController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\InstrukturController;
use App\Http\Controllers\IzinController;
use App\Http\Controllers\JadwalHarianController;
use App\Http\Controllers\JadwalUmumController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PresensiGymController;
use App\Http\Controllers\PresensiInstrukturController;
use App\Http\Controllers\PresensiKelasController;
use Illuminate\Support\Facades\Route;

// Roles (see App\Http\Middleware\EnsureRole):
//   admin, mo, kasir  -> pegawai.id_role 1, 2, 3 (web, and mo on Android)
//   member, instruktur -> Android

Route::name('api.')->group(function () {

    // ── Public ──
    Route::post('loginAndroid', [AuthController::class, 'loginAndroid'])->name('loginAndroid');
    Route::post('login', [AuthController::class, 'login'])->name('login');
    Route::post('loginWeb', [AuthController::class, 'loginWeb'])->name('loginWeb');
    // Weekly schedule and prices for the app's guest screen (no personal data)
    Route::get('jadwalPublik', [JadwalUmumController::class, 'publik'])->middleware('throttle:60,1')->name('jadwalPublik');

    Route::middleware('auth:sanctum')->group(function () {

        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        // ── Shared reads ──
        Route::get('jadwalHarian', [JadwalHarianController::class, 'index'])->name('jadwalHarian.index');
        Route::get('jadwalHarian/{jadwalHarian}', [JadwalHarianController::class, 'show'])->name('jadwalHarian.show');

        Route::middleware('role:admin,mo,kasir')->group(function () {
            Route::get('instruktur', [InstrukturController::class, 'index'])->name('instruktur.index');
            Route::get('instruktur/{instruktur}', [InstrukturController::class, 'show'])->name('instruktur.show');
            Route::get('kelas', [KelasController::class, 'index'])->name('kelas.index');
            Route::get('kelas/{kelas}', [KelasController::class, 'show'])->name('kelas.show');
            Route::get('profilePegawai/{pegawai}', [PegawaiController::class, 'profilePegawai'])->name('profilePegawai');
        });

        // ── Admin ──
        Route::middleware('role:admin')->group(function () {
            Route::apiResource('pegawai', PegawaiController::class);
            Route::apiResource('instruktur', InstrukturController::class)->only(['store', 'update', 'destroy']);
            Route::apiResource('kelas', KelasController::class)->only(['store', 'update', 'destroy'])->parameters(['kelas' => 'kelas']);
        });

        // ── Manajer Operasional ──
        Route::middleware('role:mo')->group(function () {
            Route::apiResource('jadwalUmum', JadwalUmumController::class);
            Route::post('jadwalHarian', [JadwalHarianController::class, 'store'])->name('jadwalHarian.store');
            Route::put('jadwalHarian/{jadwalHarian}', [JadwalHarianController::class, 'update'])->name('jadwalHarian.update');
            Route::get('izin', [IzinController::class, 'index'])->name('izin.index');
            Route::put('izin/{izin}', [IzinController::class, 'update'])->name('izin.update');

            Route::get('laporanKinerjaInstruktur/{bulan}/{tahun}', [LaporanController::class, 'laporanKinerjaInstruktur'])->name('laporanKinerjaInstruktur');
            Route::get('laporanAktivitasGym/{bulan}/{tahun}', [LaporanController::class, 'laporanAktivitasGym'])->name('laporanAktivitasGym');
            Route::get('dropdownAktivitasGym', [LaporanController::class, 'dropdownAktivitasGym'])->name('dropdownAktivitasGym');
            Route::get('laporanAktivitasKelas/{bulan}/{tahun}', [LaporanController::class, 'laporanAktivitasKelas'])->name('laporanAktivitasKelas');
            Route::get('dropdownAktivitasKelas', [LaporanController::class, 'dropdownAktivitasKelas'])->name('dropdownAktivitasKelas');
            Route::get('laporanPendapatan/{tahun}', [LaporanController::class, 'laporanPendapatan'])->name('laporanPendapatan');
            Route::get('dropdownPendapatan', [LaporanController::class, 'dropdownPendapatan'])->name('dropdownPendapatan');
        });

        // MO marks instructor attendance from the Android app
        Route::middleware('role:mo,admin')->group(function () {
            Route::get('presensiInstruktur', [PresensiInstrukturController::class, 'index'])->name('presensiInstruktur.index');
            Route::post('presensiInstruktur', [PresensiInstrukturController::class, 'store'])->name('presensiInstruktur.store');
        });

        // ── Kasir ──
        Route::middleware('role:kasir')->group(function () {
            Route::apiResource('member', MemberController::class);
            Route::apiResource('aktivasi', AktivasiController::class)->only(['store', 'show']);
            Route::apiResource('depositReguler', DepositRegulerController::class)->only(['store', 'show']);
            Route::apiResource('depositKelas', DepositKelasController::class)->only(['store', 'show']);
            Route::get('presensiGym', [PresensiGymController::class, 'index'])->name('presensiGym.index');
            Route::get('presensiGym/{id}', [PresensiGymController::class, 'show'])->name('presensiGym.show');
            Route::put('presensiGym/{id}', [PresensiGymController::class, 'update'])->name('presensiGym.update');
            Route::get('presensiKelas', [PresensiKelasController::class, 'index'])->name('presensiKelas.index');
            Route::get('cetakStruk/{id}', [PresensiKelasController::class, 'cetakStruk'])->name('cetakStruk');

            Route::get('expiring', [ExpiryController::class, 'expiring'])->name('expiring');
            Route::post('resetMember', [ExpiryController::class, 'expireNow'])->name('resetMember');
        });

        // ── Instruktur ──
        Route::middleware('role:instruktur')->group(function () {
            Route::get('presensiKelas/{id}', [PresensiKelasController::class, 'show'])->name('presensiKelas.show');
            Route::put('presensiKelas/{id}', [PresensiKelasController::class, 'update'])->name('presensiKelas.update');
            Route::post('izin', [IzinController::class, 'store'])->name('izin.store');
            Route::get('historyInstruktur/{id}', [HistoryController::class, 'historyInstruktur'])->name('historyInstruktur');
            Route::get('profileInstruktur/{id}', [InstrukturController::class, 'profileInstruktur'])->name('profileInstruktur');
        });

        // ── Member ──
        Route::middleware('role:member')->group(function () {
            Route::post('bookingGym', [BookingGymController::class, 'store'])->name('bookingGym.store');
            Route::get('slotGym', [BookingGymController::class, 'slots'])->name('slotGym');
            Route::get('bookingGym/{id}', [BookingGymController::class, 'show'])->name('bookingGym.show');
            Route::delete('bookingGym/{id}', [BookingGymController::class, 'destroy'])->name('bookingGym.destroy');
            Route::delete('bookingGym/{id_member}/{tanggal}', [BookingGymController::class, 'destroyByDate'])->name('bookingGym.customDestroy');
            Route::post('bookingKelas', [BookingKelasController::class, 'store'])->name('bookingKelas.store');
            Route::get('bookingKelas/{id_member}', [BookingKelasController::class, 'show'])->name('bookingKelas.show');
            Route::delete('bookingKelas/{id}', [BookingKelasController::class, 'destroy'])->name('bookingKelas.destroy');
            Route::get('historyMemberPresensi/{id}', [HistoryController::class, 'historyMemberPresensi'])->name('historyMemberPresensi');
            Route::get('historyMemberTransaksi/{id}', [HistoryController::class, 'historyMemberTransaksi'])->name('historyMemberTransaksi');
            Route::get('profileMember/{id}', [MemberController::class, 'profileMember'])->name('profileMember');
        });
    });
});
