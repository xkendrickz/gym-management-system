<?php

namespace Tests\Feature;

use App\Models\Instruktur;
use App\Models\Kelas;
use App\Models\Member;
use App\Models\Pegawai;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Covers the gaps found in the user-spec audit: role checks, the reports and
 * receipts that used MySQL-only SQL, class booking, lateness, leave rejection,
 * member edit/delete and regular-deposit receipts.
 */
class SpecAuditTest extends TestCase
{
    use RefreshDatabase;

    private function pegawai(int $role): Pegawai
    {
        return Pegawai::create([
            'nama_pegawai' => "Pegawai {$role}",
            'username'     => "pegawai{$role}_" . uniqid(),
            'password'     => Hash::make('password'),
            'id_role'      => $role,
        ]);
    }

    private function member(array $override = []): Member
    {
        return Member::factory()->create(array_merge(['status' => 1], $override));
    }

    /** @return array{0:int,1:int,2:Instruktur} [id_jadwal_harian, id_kelas, instruktur] */
    private function jadwal(?string $date = null, string $jam = '07:00:00', int $tarif = 50000): array
    {
        $instruktur = Instruktur::factory()->create();
        $kelas = Kelas::create(['nama_kelas' => 'Yoga', 'tarif' => $tarif]);
        $umum = DB::table('jadwal_umum')->insertGetId([
            'id_instruktur' => $instruktur->id_instruktur,
            'id_kelas'      => $kelas->id_kelas,
            'hari'          => 'monday',
            'jam'           => $jam,
        ], 'id_jadwal_umum');
        $harian = $this->insertSession([
            'id_jadwal_umum' => $umum,
            'hari'           => $date ?? Carbon::tomorrow()->toDateString(),
        ], 'id_jadwal_harian');

        return [$harian, $kelas->id_kelas, $instruktur];
    }

    // ── Auth and roles ──

    #[Group('NFR-SEC-01')]
    public function test_unauthenticated_request_gets_json_401_without_accept_header()
    {
        $this->get('/api/member')->assertStatus(401)->assertJson(['message' => 'Unauthenticated.']);
    }

    #[Group('NFR-SEC-02')]
    public function test_member_cannot_call_admin_endpoints()
    {
        Sanctum::actingAs($this->member());

        $target = $this->pegawai(1);
        $this->deleteJson("/api/pegawai/{$target->id_pegawai}")->assertStatus(403);
        $this->getJson('/api/member')->assertStatus(403);
        $this->assertDatabaseHas('pegawai', ['id_pegawai' => $target->id_pegawai]);
    }

    #[Group('NFR-SEC-02')]
    public function test_kasir_cannot_manage_staff_or_reports()
    {
        Sanctum::actingAs($this->pegawai(3));

        $this->getJson('/api/pegawai')->assertStatus(403);
        $this->getJson('/api/laporanPendapatan/2026')->assertStatus(403);
        $this->getJson('/api/member')->assertStatus(200);
    }

    #[Group('NFR-SEC-03')]
    public function test_member_reads_only_their_own_records()
    {
        $me = $this->member();
        $other = $this->member();
        Sanctum::actingAs($me);

        // The account comes from the token; there is no route that takes a member id
        $this->getJson('/api/me/member')->assertOk()->assertJsonPath('data.nama_member', $me->nama_member);
        $this->getJson('/api/me/presensi')->assertOk();
        $this->getJson("/api/historyMemberPresensi/{$other->id_member}")->assertNotFound();
        $this->getJson("/api/profileMember/{$other->id_member}")->assertNotFound();
        $this->getJson("/api/bookingKelas/{$other->id_member}")->assertStatus(405);

        // Staff and instructors are refused
        Sanctum::actingAs(Instruktur::factory()->create());
        $this->getJson('/api/me/member')->assertForbidden();
    }

    #[Group('FR-ADM-01')]
    public function test_admin_can_create_mo_account()
    {
        Sanctum::actingAs($this->pegawai(1));

        $this->postJson('/api/pegawai', [
            'id_role'       => 2,
            'nama_pegawai'  => 'MO Baru',
            'tanggal_lahir' => '1990-01-01',
            'username'      => 'mobaru',
            'password'      => 'secret123',
        ])->assertStatus(201);

        $this->assertDatabaseHas('pegawai', ['username' => 'mobaru', 'id_role' => 2]);
    }

    // ── Reports (MySQL-only SQL before) ──

    #[Group('FR-RPT-01')]
    #[Group('FR-RPT-02')]
    #[Group('FR-RPT-03')]
    #[Group('FR-RPT-04')]
    public function test_all_reports_and_dropdowns_work()
    {
        Sanctum::actingAs($this->pegawai(2));
        $member = $this->member();
        [$harian] = $this->jadwal(Carbon::today()->toDateString());
        DB::table('booking_gym')->insert([
            'id_member' => $member->id_member, 'tanggal' => Carbon::today()->toDateString(),
            'slot_waktu' => '07:00', 'status' => 1,
        ]);
        DB::table('booking_kelas')->insert([
            'id_member' => $member->id_member, 'id_jadwal_harian' => $harian,
            'no_booking' => 'BK-1', 'jenis' => 'reguler', 'status' => 1,
        ]);

        $bulan = Carbon::today()->month;
        $tahun = Carbon::today()->year;

        $this->getJson('/api/dropdownAktivitasGym')->assertOk()
            ->assertJsonPath('data.months.0.month', $bulan)
            ->assertJsonPath('data.years.0.year', $tahun);
        $this->getJson('/api/dropdownAktivitasKelas')->assertOk()->assertJsonPath('data.years.0.year', $tahun);
        $this->getJson('/api/dropdownPendapatan')->assertOk();

        $this->getJson("/api/laporanAktivitasGym/{$bulan}/{$tahun}")->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.tanggal', Carbon::today()->locale('id')->translatedFormat('j F Y'));
        $this->getJson("/api/laporanAktivitasKelas/{$bulan}/{$tahun}")->assertOk()
            ->assertJsonPath('data.0.total_peserta', 1);
        $this->getJson("/api/laporanKinerjaInstruktur/{$bulan}/{$tahun}")->assertOk();
        $this->getJson("/api/laporanPendapatan/{$tahun}")->assertOk();
    }

    // ── Receipts (MySQL-only SQL before) ──

    #[Group('FR-ATT-01')]
    #[Group('FR-ATT-03')]
    public function test_gym_and_class_receipts_print()
    {
        Sanctum::actingAs($this->pegawai(3));
        $member = $this->member();
        $booking = DB::table('booking_gym')->insertGetId([
            'id_member' => $member->id_member, 'tanggal' => Carbon::today()->toDateString(),
            'slot_waktu' => '07:00', 'status' => 0,
        ], 'id_booking_gym');

        $id = $this->putJson("/api/presensiGym/{$booking}")->assertOk()->json('data.id_presensi_gym');
        $this->getJson("/api/presensiGym/{$id}")->assertOk()->assertJsonStructure(['data' => ['tanggal', 'no_struk']]);
        $this->putJson("/api/presensiGym/{$booking}")->assertStatus(409);

        [$harian] = $this->jadwal(Carbon::today()->toDateString());
        $bk = DB::table('booking_kelas')->insertGetId([
            'id_member' => $member->id_member, 'id_jadwal_harian' => $harian,
            'no_booking' => 'BK-2', 'jenis' => 'reguler', 'status' => 1,
        ], 'id_booking_kelas');
        $pk = DB::table('presensi_kelas')->insertGetId([
            'id_booking_kelas' => $bk, 'no_struk' => '26.12.1', 'tanggal' => now(),
        ], 'id_presensi_kelas');

        $this->getJson("/api/presensiKelas/{$pk}/struk")->assertOk()
            ->assertJsonPath('data.tanggal', now()->format('d/m/Y H:i'));
    }

    // ── Kasir ──

    #[Group('FR-MEM-02')]
    public function test_kasir_can_edit_and_delete_member()
    {
        Sanctum::actingAs($this->pegawai(3));
        $member = $this->member();

        $this->putJson("/api/member/{$member->id_member}", [
            'nama_member'   => 'Nama Baru',
            'alamat'        => 'Jl. Baru',
            'tanggal_lahir' => '1995-01-01',
            'telepon'       => '081234567890',
            'email'         => 'baru@example.com',
        ])->assertOk()->assertJsonPath('data.nama_member', 'Nama Baru');

        $this->deleteJson("/api/member/{$member->id_member}")->assertOk();
        // Deactivated, not erased: their transactions stay
        $this->assertSoftDeleted('member', ['id_member' => $member->id_member]);
    }

    #[Group('FR-DEP-01')]
    public function test_regular_deposit_records_logged_in_cashier_and_prints()
    {
        $kasir = $this->pegawai(3);
        Sanctum::actingAs($kasir);
        $member = $this->member(['sisa_deposit_reguler' => 600000]);

        $id = $this->postJson('/api/depositReguler', ['id_member' => $member->id_member, 'deposit' => 3000000])
            ->assertStatus(201)->json('data.id_deposit_reguler');

        $this->getJson("/api/depositReguler/{$id}")->assertOk()
            ->assertJsonPath('data.id_pegawai', $kasir->id_pegawai)
            ->assertJsonPath('data.no_struk', now()->format('y.m') . ".{$id}");
        $this->assertEquals(3900000, (float) $member->fresh()->sisa_deposit_reguler);
    }

    #[Group('FR-DEP-02')]
    public function test_class_deposit_receipt_numbers_are_unique_and_balance_updates()
    {
        Sanctum::actingAs($this->pegawai(3));
        [, $idKelas] = $this->jadwal();
        $a = $this->member();
        $b = $this->member();

        $this->postJson('/api/depositKelas', ['id_member' => $a->id_member, 'id_kelas' => $idKelas, 'deposit' => 5])->assertStatus(201);
        // Same class, same month: used to collide on the unique no_struk
        $this->postJson('/api/depositKelas', ['id_member' => $b->id_member, 'id_kelas' => $idKelas, 'deposit' => 10])->assertStatus(201);

        $this->assertDatabaseHas('deposit_paket', ['id_member' => $a->id_member, 'jumlah_deposit_paket' => 6]);
        $this->assertDatabaseHas('deposit_paket', ['id_member' => $b->id_member, 'jumlah_deposit_paket' => 13]);
    }

    // ── Manajer Operasional ──

    #[Group('FR-LEV-02')]
    public function test_mo_can_reject_leave_request()
    {
        Sanctum::actingAs($this->pegawai(2));
        [$harian, , $instruktur] = $this->jadwal();
        $izin = DB::table('izin')->insertGetId([
            'id_instruktur' => $instruktur->id_instruktur, 'id_jadwal_harian' => $harian,
            'detail_izin' => 'Sakit', 'tanggal_izin' => Carbon::tomorrow()->toDateString(), 'konfirmasi' => 0,
        ], 'id_izin');

        $this->putJson("/api/izin/{$izin}", ['konfirmasi' => 2])->assertOk()->assertJsonPath('message', 'Izin ditolak.');
        $this->assertDatabaseHas('izin', ['id_izin' => $izin, 'konfirmasi' => 2]);
    }

    #[Group('FR-ATT-04')]
    public function test_instructor_attendance_records_lateness()
    {
        $this->travelTo(Carbon::today()->setTime(8, 30));
        Sanctum::actingAs($this->pegawai(2));
        [$harian, , $instruktur] = $this->jadwal(Carbon::today()->toDateString(), '07:00:00');

        $this->postJson('/api/presensiInstruktur', [
            'id_jadwal_harian' => $harian, 'mulai_kelas' => '07:15', 'selesai_kelas' => '08:00',
        ])->assertStatus(201)->assertJsonPath('data.terlambat_menit', 15);

        // Lateness is stored per session and credited to the instructor who taught
        $this->assertDatabaseHas('presensi_instruktur', [
            'id_jadwal_harian' => $harian, 'id_instruktur' => $instruktur->id_instruktur, 'terlambat_menit' => 15,
        ]);
        $this->postJson('/api/presensiInstruktur', [
            'id_jadwal_harian' => $harian, 'mulai_kelas' => '07:00', 'selesai_kelas' => '08:00',
        ])->assertStatus(409);
    }

    // ── Member class booking ──

    #[Group('FR-BKG-03')]
    #[Group('FR-BKG-04')]
    public function test_member_books_class_with_regular_deposit_and_cancels_with_refund()
    {
        $member = $this->member(['sisa_deposit_reguler' => 100000]);
        Sanctum::actingAs($member);
        [$harian] = $this->jadwal(Carbon::today()->addDays(2)->toDateString());

        $id = $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $harian])
            ->assertStatus(201)->assertJsonPath('data.jenis', 'reguler')->json('data.id_booking_kelas');
        $this->assertEquals(50000, (float) $member->fresh()->sisa_deposit_reguler);

        // Booking the same session twice is refused
        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $harian])->assertStatus(409);
        $this->getJson('/api/me/bookingKelas')->assertOk()->assertJsonCount(1, 'data');

        $this->deleteJson("/api/bookingKelas/{$id}")->assertOk();
        $this->assertEquals(100000, (float) $member->fresh()->sisa_deposit_reguler);
    }

    #[Group('FR-BKG-03')]
    public function test_member_books_class_from_package_first()
    {
        $member = $this->member(['sisa_deposit_reguler' => 0]);
        [$harian, $idKelas] = $this->jadwal();
        DB::table('deposit_paket')->insert([
            'id_member' => $member->id_member, 'id_pegawai' => $this->pegawai(3)->id_pegawai,
            'id_kelas' => $idKelas, 'no_struk' => 'DP-1', 'harga' => 250000, 'tanggal' => Carbon::today()->toDateString(),
            'deposit' => 5, 'jumlah_deposit_paket' => 6, 'berlaku_sampai' => Carbon::today()->addMonth()->toDateString(),
        ]);
        Sanctum::actingAs($member);

        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $harian])
            ->assertStatus(201)->assertJsonPath('data.jenis', 'paket');
        $this->assertDatabaseHas('deposit_paket', ['id_member' => $member->id_member, 'jumlah_deposit_paket' => 5]);
    }

    #[Group('FR-BKG-03')]
    public function test_inactive_or_broke_member_cannot_book_class()
    {
        [$harian] = $this->jadwal();

        Sanctum::actingAs($this->member(['status' => 0, 'sisa_deposit_reguler' => 100000]));
        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $harian])->assertStatus(400);

        Sanctum::actingAs($this->member(['sisa_deposit_reguler' => 0]));
        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $harian])->assertStatus(400);
    }

    #[Group('FR-ATT-05')]
    #[Group('FR-DEP-03')]
    public function test_member_history_works()
    {
        $member = $this->member();
        Sanctum::actingAs($member);
        [$harian] = $this->jadwal();
        DB::table('booking_kelas')->insert([
            'id_member' => $member->id_member, 'id_jadwal_harian' => $harian,
            'no_booking' => 'BK-3', 'jenis' => 'reguler', 'status' => 0,
        ]);
        DB::table('booking_gym')->insert([
            'id_member' => $member->id_member, 'tanggal' => Carbon::today()->toDateString(),
            'slot_waktu' => '07:00', 'status' => 1,
        ]);

        $this->getJson('/api/me/presensi')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/me/transaksi')->assertOk();
    }

    #[Group('FR-ATT-06')]
    #[Group('FR-SCH-04')]
    public function test_instructor_history_and_schedule_work()
    {
        [$harian, , $instruktur] = $this->jadwal();
        Sanctum::actingAs($instruktur);

        $this->getJson('/api/me/riwayat')->assertOk();
        $this->getJson("/api/jadwalHarian?id_instruktur={$instruktur->id_instruktur}")->assertOk()
            ->assertJsonPath('data.0.id_jadwal_harian', $harian);
    }
}
