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
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PembatalanController;
use App\Http\Controllers\PresensiGymController;
use App\Http\Controllers\PresensiInstrukturController;
use App\Http\Controllers\PresensiKelasController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

// Roles (see App\Http\Middleware\EnsureRole):
//   admin, mo, kasir  -> pegawai.id_role 1, 2, 3 (staff portal)
//   member, instruktur -> member and instructor screens of the web app

// Ids are numbers; anything else is a 404 before it reaches the database
Route::patterns(array_fill_keys([
    'pegawai', 'instruktur', 'kelas', 'member', 'jadwalUmum', 'jadwalHarian',
    'izin', 'aktivasi', 'depositReguler', 'depositKela', 'pembatalan', 'id',
], '[0-9]{1,18}'));

Route::name('api.')->group(function () {

    // ── Public ──
    Route::post('login', [AuthController::class, 'login'])->name('login');
    // Weekly schedule and prices for the app's guest screen (no personal data)
    Route::get('jadwalUmum/publik', [JadwalUmumController::class, 'publik'])->middleware('throttle:60,1')->name('jadwalUmum.publik');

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

        // MO and kasir call the members of a class that changed
        Route::get('jadwalHarian/{jadwalHarian}/peserta', [JadwalHarianController::class, 'peserta'])
            ->middleware('role:mo,kasir')->name('jadwalHarian.peserta');

        // The instructor marks members present, and the MO those they missed
        Route::put('presensiKelas/{id}', [PresensiKelasController::class, 'update'])
            ->middleware('role:instruktur,mo')->name('presensiKelas.update');

        // A member books for themselves; the kasir for the member they name
        Route::middleware('role:member,kasir')->group(function () {
            Route::get('bookingGym/slots', [BookingGymController::class, 'slots'])->name('bookingGym.slots');
            Route::post('bookingGym', [BookingGymController::class, 'store'])->name('bookingGym.store');
            Route::delete('bookingGym/{id}', [BookingGymController::class, 'destroy'])->name('bookingGym.destroy');
            Route::post('bookingKelas', [BookingKelasController::class, 'store'])->name('bookingKelas.store');
            Route::delete('bookingKelas/{id}', [BookingKelasController::class, 'destroy'])->name('bookingKelas.destroy');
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
            Route::get('pembatalan', [PembatalanController::class, 'index'])->name('pembatalan.index');
            Route::put('pembatalan/{pembatalan}', [PembatalanController::class, 'update'])->name('pembatalan.update');

            Route::get('laporanKinerjaInstruktur/{bulan}/{tahun}', [LaporanController::class, 'laporanKinerjaInstruktur'])->name('laporanKinerjaInstruktur');
            Route::get('laporanAktivitasGym/{bulan}/{tahun}', [LaporanController::class, 'laporanAktivitasGym'])->name('laporanAktivitasGym');
            Route::get('dropdownAktivitasGym', [LaporanController::class, 'dropdownAktivitasGym'])->name('dropdownAktivitasGym');
            Route::get('laporanAktivitasKelas/{bulan}/{tahun}', [LaporanController::class, 'laporanAktivitasKelas'])->name('laporanAktivitasKelas');
            Route::get('dropdownAktivitasKelas', [LaporanController::class, 'dropdownAktivitasKelas'])->name('dropdownAktivitasKelas');
            Route::get('laporanPendapatan/{tahun}', [LaporanController::class, 'laporanPendapatan'])->name('laporanPendapatan');
            Route::get('dropdownPendapatan', [LaporanController::class, 'dropdownPendapatan'])->name('dropdownPendapatan');
        });

        // MO marks instructor attendance
        Route::middleware('role:mo,admin')->group(function () {
            Route::get('presensiInstruktur', [PresensiInstrukturController::class, 'index'])->name('presensiInstruktur.index');
            Route::post('presensiInstruktur', [PresensiInstrukturController::class, 'store'])->name('presensiInstruktur.store');
            Route::post('presensiInstruktur/{jadwalHarian}/mulai', [PresensiInstrukturController::class, 'mulai'])->name('presensiInstruktur.mulai');
            Route::post('presensiInstruktur/{jadwalHarian}/selesai', [PresensiInstrukturController::class, 'selesai'])->name('presensiInstruktur.selesai');
            Route::put('presensiInstruktur/{jadwalHarian}', [PresensiInstrukturController::class, 'update'])->name('presensiInstruktur.update');
        });

        // ── Kasir ──
        Route::middleware('role:kasir')->group(function () {
            Route::apiResource('member', MemberController::class);
            Route::get('member/{member}/booking', [MemberController::class, 'booking'])->name('member.booking');
            Route::get('transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
            Route::apiResource('aktivasi', AktivasiController::class)->only(['store', 'show']);
            Route::apiResource('depositReguler', DepositRegulerController::class)->only(['store', 'show']);
            Route::apiResource('depositKelas', DepositKelasController::class)->only(['store', 'show']);
            Route::post('pembatalan', [PembatalanController::class, 'store'])->name('pembatalan.store');
            Route::get('presensiGym', [PresensiGymController::class, 'index'])->name('presensiGym.index');
            Route::get('presensiGym/{id}', [PresensiGymController::class, 'show'])->name('presensiGym.show');
            Route::put('presensiGym/{id}', [PresensiGymController::class, 'update'])->name('presensiGym.update');
            Route::get('presensiKelas', [PresensiKelasController::class, 'index'])->name('presensiKelas.index');
            Route::get('presensiKelas/{id}/struk', [PresensiKelasController::class, 'struk'])->name('presensiKelas.struk');

            Route::get('expiring', [ExpiryController::class, 'expiring'])->name('expiring');
            Route::post('member/expire', [ExpiryController::class, 'expireNow'])->name('member.expire');
        });

        // ── Member and instruktur ──
        // me/... routes read the account from the token, never from the URL
        Route::middleware('role:member,instruktur')->group(function () {
            Route::get('me/notifikasi', [NotifikasiController::class, 'index'])->name('me.notifikasi');
            Route::put('me/notifikasi/baca', [NotifikasiController::class, 'baca'])->name('me.notifikasi.baca');
        });

        // ── Instruktur ──
        Route::middleware('role:instruktur')->group(function () {
            Route::get('me/instruktur', [InstrukturController::class, 'profileInstruktur'])->name('me.instruktur');
            Route::get('me/jadwal', [JadwalHarianController::class, 'mine'])->name('me.jadwal');
            Route::get('me/peserta', [PresensiKelasController::class, 'peserta'])->name('me.peserta');
            Route::get('me/riwayat', [HistoryController::class, 'historyInstruktur'])->name('me.riwayat');
            Route::post('izin', [IzinController::class, 'store'])->name('izin.store');
        });

        // ── Member ──
        Route::middleware('role:member')->group(function () {
            Route::get('me/member', [MemberController::class, 'profileMember'])->name('me.member');
            Route::get('me/bookingGym', [BookingGymController::class, 'mine'])->name('me.bookingGym');
            Route::get('me/bookingKelas', [BookingKelasController::class, 'mine'])->name('me.bookingKelas');
            Route::get('me/presensi', [HistoryController::class, 'historyMemberPresensi'])->name('me.presensi');
            Route::get('me/transaksi', [HistoryController::class, 'historyMemberTransaksi'])->name('me.transaksi');
        });
    });
});
