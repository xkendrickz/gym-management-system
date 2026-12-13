<?php

namespace Tests\Feature;

use App\Models\Instruktur;
use App\Models\Kelas;
use App\Models\Member;
use App\Models\Pegawai;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Requirements that the second SKPL/DPPL review found still open.
 */
class SpecGapsTest extends TestCase
{
    use RefreshDatabase;

    private Instruktur $instruktur;

    private Kelas $kelas;

    private int $umum;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:00:00')); // a Monday
        $this->instruktur = Instruktur::factory()->create(['nama_instruktur' => 'Ani']);
        $this->kelas = Kelas::create(['nama_kelas' => 'Yoga', 'tarif' => 50000]);
        $this->umum = DB::table('jadwal_umum')->insertGetId([
            'id_instruktur' => $this->instruktur->id_instruktur,
            'id_kelas'      => $this->kelas->id_kelas,
            'hari'          => 'wednesday',
            'jam'           => '09:00:00',
        ], 'id_jadwal_umum');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function pegawai(int $role, ?string $username = null): Pegawai
    {
        return Pegawai::create([
            'nama_pegawai' => "Staff {$role}", 'username' => $username ?? 'staff_' . uniqid(),
            'password' => Hash::make('password123'), 'id_role' => $role,
        ]);
    }

    private function activeMember(array $attrs = []): Member
    {
        return Member::factory()->create($attrs + [
            'status' => 1,
            'masa_aktif' => Carbon::today()->addYear()->toDateString(),
            'sisa_deposit_reguler' => 500000,
        ]);
    }

    // ── FR-SCH-01: sessions keep their own class, instructor and time ──

    public function test_fr_sch_01_editing_a_weekly_slot_does_not_move_generated_sessions()
    {
        Sanctum::actingAs($this->pegawai(2));
        $this->postJson('/api/jadwalHarian')->assertStatus(201)->assertJsonPath('data.dibuat', 1);
        $budi = Instruktur::factory()->create(['nama_instruktur' => 'Budi']);

        $this->putJson("/api/jadwalUmum/{$this->umum}", [
            'hari' => 'friday', 'jam' => '18:00', 'id_instruktur' => $budi->id_instruktur,
        ])->assertOk();

        $session = $this->getJson('/api/jadwalHarian')->json('data.0');
        $this->assertSame('2026-12-16', Carbon::parse($session['hari'])->toDateString());
        $this->assertSame('09:00:00', $session['jam']);
        $this->assertSame('Ani', $session['nama_instruktur']);
    }

    public function test_fr_sch_04_a_missing_session_answers_404()
    {
        Sanctum::actingAs($this->pegawai(2));
        $this->getJson('/api/jadwalHarian/999999')->assertNotFound();
    }

    // ── Q-4 and FR-BKG: booking horizon, gym slots, upcoming bookings ──

    public function test_fr_bkg_01_gym_and_class_bookings_open_at_most_seven_days_ahead()
    {
        $member = $this->activeMember();
        Sanctum::actingAs($member);

        $this->postJson('/api/bookingGym', ['tanggal' => '2026-12-22', 'slot_waktu' => '09:00'])->assertStatus(400);
        $this->postJson('/api/bookingGym', ['tanggal' => '2026-12-21', 'slot_waktu' => '09:00'])->assertStatus(201);

        $far = $this->insertSession(['id_jadwal_umum' => $this->umum, 'hari' => '2026-12-23']);
        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $far])->assertStatus(400);
    }

    public function test_fr_bkg_01_slot_list_shows_the_configured_slots_and_places_taken()
    {
        $member = $this->activeMember();
        Sanctum::actingAs($member);
        $this->postJson('/api/bookingGym', ['tanggal' => '2026-12-15', 'slot_waktu' => '07:00'])->assertStatus(201);

        $slots = $this->getJson('/api/slotGym?tanggal=2026-12-15')->assertOk()->json('data');
        $this->assertCount(count(config('gym.gym.slots')), $slots);
        $this->assertSame(['slot_waktu' => '07:00:00', 'terisi' => 1, 'kapasitas' => 10, 'tersedia' => true], $slots[0]);

        // Today's 09:00 slot has started at 10:00
        $today = collect($this->getJson('/api/slotGym')->json('data'))->keyBy('slot_waktu');
        $this->assertFalse($today['09:00:00']['tersedia']);
        $this->assertTrue($today['11:00:00']['tersedia']);
    }

    public function test_fr_bkg_02_upcoming_gym_bookings_leave_out_past_ones_and_cancel_by_id()
    {
        $member = $this->activeMember();
        $other = $this->activeMember();
        $past = DB::table('booking_gym')->insertGetId([
            'id_member' => $member->id_member, 'tanggal' => '2026-12-11', 'slot_waktu' => '09:00:00', 'status' => 0,
        ], 'id_booking_gym');

        Sanctum::actingAs($member);
        $id = $this->postJson('/api/bookingGym', ['tanggal' => '2026-12-16', 'slot_waktu' => '15:00'])
            ->assertStatus(201)->json('data.id_booking_gym');

        $list = $this->getJson("/api/bookingGym/{$member->id_member}")->assertOk()->json('data');
        $this->assertSame([$id], array_column($list, 'id_booking_gym'));

        Sanctum::actingAs($other);
        $this->deleteJson("/api/bookingGym/{$id}")->assertForbidden();

        Sanctum::actingAs($member);
        $this->deleteJson("/api/bookingGym/{$past}")->assertStatus(400);
        $this->deleteJson("/api/bookingGym/{$id}")->assertOk();
        $this->assertDatabaseHas('booking_gym', ['id_booking_gym' => $id, 'status' => 2]);
    }

    // ── FR-EXP-02: what runs out soon ──

    public function test_fr_exp_02_kasir_sees_memberships_and_packages_ending_within_seven_days()
    {
        $soon = $this->activeMember(['masa_aktif' => '2026-12-18']);
        $ended = Member::factory()->create(['status' => 0, 'masa_aktif' => '2026-12-01']);
        $this->activeMember(['masa_aktif' => '2027-03-01']);              // far away
        Member::factory()->create(['status' => 0, 'masa_aktif' => '2025-01-01']); // long gone
        $kasir = $this->pegawai(3);

        $paket = fn (Member $m, string $until, int $sisa = 3) => DB::table('deposit_paket')->insertGetId([
            'id_member' => $m->id_member, 'id_pegawai' => $kasir->id_pegawai, 'id_kelas' => $this->kelas->id_kelas,
            'no_struk' => uniqid(), 'harga' => 250000, 'tanggal' => '2026-11-20', 'deposit' => 5,
            'jumlah_deposit_paket' => $sisa, 'berlaku_sampai' => $until,
        ], 'id_deposit_paket');
        $expiring = $paket($soon, '2026-12-17');
        $paket($ended, '2026-12-10');
        $paket($ended, '2027-01-10');      // newer package for the class: the old one is not listed
        $paket($soon, '2026-12-15', 0);    // used up

        Sanctum::actingAs($kasir);
        $data = $this->getJson('/api/expiring')->assertOk()->json('data');

        $this->assertSame([$ended->member_id, $soon->member_id], array_column($data['member'], 'member_id'));
        $this->assertSame([true, false], array_column($data['member'], 'sudah_berakhir'));
        $this->assertSame([$expiring], array_column($data['paket'], 'id_deposit_paket'));
    }

    // ── Accounts ──

    public function test_dppl_7_3_the_kasir_cannot_sign_in_on_android_but_the_mo_can()
    {
        $this->pegawai(3, 'kasirku');
        $this->pegawai(2, 'moku');

        $this->postJson('/api/loginAndroid', ['username' => 'kasirku', 'password' => 'password123'])->assertForbidden();
        $this->postJson('/api/loginAndroid', ['username' => 'moku', 'password' => 'password123'])
            ->assertOk()->assertJsonPath('data.userType', 'pegawai');
    }

    public function test_nfr_sec_03_staff_read_only_their_own_profile_except_admin()
    {
        $mo = $this->pegawai(2);
        $kasir = $this->pegawai(3);

        Sanctum::actingAs($kasir);
        $this->getJson("/api/profilePegawai/{$kasir->id_pegawai}")->assertOk();
        $this->getJson("/api/profilePegawai/{$mo->id_pegawai}")->assertForbidden();

        Sanctum::actingAs($this->pegawai(1));
        $this->getJson("/api/profilePegawai/{$mo->id_pegawai}")->assertOk();
    }

    // ── Q-7: guest screen ──

    public function test_q_7_guests_see_the_weekly_schedule_and_prices_without_logging_in()
    {
        $this->getJson('/api/jadwalPublik')
            ->assertOk()
            ->assertExactJson(['message' => 'Jadwal Umum', 'data' => [[
                'hari' => 'wednesday', 'jam' => '09:00:00', 'nama_kelas' => 'Yoga',
                'tarif' => 50000, 'nama_instruktur' => 'Ani',
            ]]]);
    }

    // ── FR-DEP-03 and NFR-USE-01: transaction history ──

    public function test_fr_dep_03_two_equal_top_ups_on_one_day_both_show_with_rupiah_amounts()
    {
        $member = $this->activeMember(['sisa_deposit_reguler' => 0]);
        Sanctum::actingAs($this->pegawai(3));
        $this->postJson('/api/depositReguler', ['id_member' => $member->id_member, 'deposit' => 100000])->assertStatus(201);
        $this->postJson('/api/depositReguler', ['id_member' => $member->id_member, 'deposit' => 100000])->assertStatus(201);

        Sanctum::actingAs($member);
        $rows = $this->getJson("/api/historyMemberTransaksi/{$member->id_member}")->assertOk()->json('data');

        $this->assertCount(2, $rows);
        $this->assertSame('Rp 100.000', $rows[0]['harga']);
        $this->assertEquals(100000, $rows[0]['nominal']);
    }

    // ── Input limits ──

    public function test_fr_rpt_bad_report_periods_answer_422()
    {
        Sanctum::actingAs($this->pegawai(2));
        $this->getJson('/api/laporanAktivitasGym/abc/2026')->assertStatus(422);
        $this->getJson('/api/laporanAktivitasKelas/13/2026')->assertStatus(422);
        $this->getJson('/api/laporanPendapatan/abc')->assertStatus(422);
        $this->getJson('/api/laporanKinerjaInstruktur/12/2026')->assertOk();
    }

    public function test_fr_dep_01_amounts_must_be_whole_rupiah_within_limits()
    {
        $member = $this->activeMember();
        Sanctum::actingAs($this->pegawai(3));
        $this->postJson('/api/depositReguler', ['id_member' => $member->id_member, 'deposit' => 1.5])->assertStatus(422);
        $this->postJson('/api/depositReguler', ['id_member' => $member->id_member, 'deposit' => 1e14])->assertStatus(422);

        Sanctum::actingAs($this->pegawai(1));
        $this->postJson('/api/kelas', ['nama_kelas' => 'X', 'tarif' => 1e15])->assertStatus(422);
        // The edit form sends back the stored decimal
        $this->putJson("/api/kelas/{$this->kelas->id_kelas}", ['nama_kelas' => 'Yoga', 'tarif' => '60000.00'])->assertOk();
    }

    public function test_fr_rpt_05_filters_offer_periods_with_data_and_indonesian_month_names()
    {
        $member = $this->activeMember();
        DB::table('booking_gym')->insert([
            ['id_member' => $member->id_member, 'tanggal' => '2026-11-03', 'slot_waktu' => '09:00:00', 'status' => 1],
            ['id_member' => $member->id_member, 'tanggal' => '2026-12-20', 'slot_waktu' => '09:00:00', 'status' => 0],
        ]);
        Sanctum::actingAs($this->pegawai(3));
        $this->postJson('/api/depositReguler', ['id_member' => $member->id_member, 'deposit' => 100000])->assertStatus(201);

        Sanctum::actingAs($this->pegawai(2));
        $this->getJson('/api/dropdownPendapatan')->assertOk()->assertExactJson(['message' => 'Laporan', 'data' => ['years' => [['year' => 2026]]]]);
        // Only check-ins count, so the future booking's month is not offered
        $this->getJson('/api/dropdownAktivitasGym')->assertOk()
            ->assertJsonPath('data.months', [['month' => 11, 'nama_bulan' => 'November']]);
    }

    public function test_fr_mem_01_member_details_are_checked()
    {
        Member::factory()->create(['email' => 'ani@example.com']);
        Sanctum::actingAs($this->pegawai(3));
        $valid = [
            'nama_member' => 'Budi', 'alamat' => 'Jl. A', 'tanggal_lahir' => '1995-05-05',
            'telepon' => '081234567890', 'email' => 'budi@example.com',
            'username' => 'budi', 'password' => 'password123',
        ];

        $this->postJson('/api/member', ['email' => 'ANI@example.com'] + $valid)->assertStatus(422)->assertJsonValidationErrors('email');
        $this->postJson('/api/member', ['tanggal_lahir' => '2090-01-01'] + $valid)->assertStatus(422)->assertJsonValidationErrors('tanggal_lahir');
        $this->postJson('/api/member', ['telepon' => 'abc!!'] + $valid)->assertStatus(422)->assertJsonValidationErrors('telepon');
        $this->postJson('/api/member', ['email' => 'Budi@Example.com'] + $valid)->assertStatus(201);
        $this->assertDatabaseHas('member', ['username' => 'budi', 'email' => 'budi@example.com']);
    }

    // ── DPPL 3.3: the database refuses negative balances ──

    public function test_nfr_dat_01_postgres_refuses_a_negative_regular_balance()
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('CHECK constraints are added on Postgres only.');
        }
        $member = $this->activeMember();

        $this->expectException(QueryException::class);
        DB::table('member')->where('id_member', $member->id_member)->update(['sisa_deposit_reguler' => -1]);
    }
}
