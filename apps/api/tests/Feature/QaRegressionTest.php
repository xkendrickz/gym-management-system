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
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * The API bugs from the QA report of 12 December 2026 (QA-02 to QA-21),
 * each repeated as its report describes, so none can come back.
 */
class QaRegressionTest extends TestCase
{
    use RefreshDatabase;

    private Instruktur $ani;

    private Kelas $yoga;

    private int $umum;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-12 13:45:00')); // a Saturday

        $this->ani = Instruktur::factory()->create(['nama_instruktur' => 'Ani']);
        $this->yoga = Kelas::create(['nama_kelas' => 'Yoga', 'tarif' => 100000]);
        $this->umum = DB::table('jadwal_umum')->insertGetId([
            'id_instruktur' => $this->ani->id_instruktur,
            'id_kelas'      => $this->yoga->id_kelas,
            'hari'          => 'sunday',
            'jam'           => '08:00:00',
        ], 'id_jadwal_umum');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function pegawai(int $role): Pegawai
    {
        return Pegawai::create([
            'nama_pegawai' => 'Staff', 'username' => 'staff_' . uniqid(),
            'password' => Hash::make('password123'), 'id_role' => $role,
        ]);
    }

    private function member(float $balance = 850000): Member
    {
        return Member::factory()->create([
            'status' => 1,
            'masa_aktif' => Carbon::today()->addYear()->toDateString(),
            'sisa_deposit_reguler' => $balance,
        ]);
    }

    private function sessionOn(Carbon $date, ?int $umum = null): int
    {
        return $this->insertSession(['id_jadwal_umum' => $umum ?? $this->umum, 'hari' => $date->toDateString()]);
    }

    private function book(Member $member, int $session): int
    {
        Sanctum::actingAs($member);

        return $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $session])
            ->assertStatus(201)->json('data.id_booking_kelas');
    }

    #[Group('NFR-DAT-01')]
    public function test_qa_02_deleting_a_weekly_entry_keeps_paid_bookings_and_money()
    {
        $member = $this->member();
        $booking = $this->book($member, $this->sessionOn(Carbon::tomorrow()));
        $this->assertEquals(750000, $member->fresh()->sisa_deposit_reguler);

        Sanctum::actingAs($this->pegawai(2));
        $this->deleteJson("/api/jadwalUmum/{$this->umum}")->assertStatus(409);

        $this->assertDatabaseHas('booking_kelas', ['id_booking_kelas' => $booking]);
        $this->assertEquals(750000, $member->fresh()->sisa_deposit_reguler);
    }

    #[Group('FR-BKG-03')]
    public function test_qa_06_a_session_cannot_exist_twice_so_cannot_be_paid_twice()
    {
        Sanctum::actingAs($this->pegawai(2));
        $this->postJson('/api/jadwalHarian')->assertStatus(201);
        $this->postJson('/api/jadwalHarian')->assertStatus(201)->assertJsonPath('data.dibuat', 0);
        $this->assertSame(1, DB::table('jadwal_harian')->count());

        $this->expectException(QueryException::class);
        $this->sessionOn(Carbon::tomorrow());
        $this->sessionOn(Carbon::tomorrow());
    }

    #[Group('FR-ATT-02')]
    public function test_qa_07_an_instructor_cannot_mark_attendance_before_the_class_day()
    {
        $member = $this->member();
        $booking = $this->book($member, $this->sessionOn(Carbon::tomorrow()));

        Sanctum::actingAs($this->ani);
        $this->putJson("/api/presensiKelas/{$booking}")->assertStatus(400);
        $this->assertDatabaseMissing('presensi_kelas', ['id_booking_kelas' => $booking]);

        // So the member can still cancel on H-1
        Sanctum::actingAs($member);
        $this->deleteJson("/api/bookingKelas/{$booking}")->assertOk();
    }

    #[Group('FR-ATT-04')]
    public function test_qa_08_instructor_attendance_only_for_todays_sessions_that_take_place()
    {
        $tomorrow = $this->sessionOn(Carbon::tomorrow());
        Sanctum::actingAs($this->pegawai(2));

        $this->postJson('/api/presensiInstruktur', [
            'id_jadwal_harian' => $tomorrow, 'mulai_kelas' => '08:30', 'selesai_kelas' => '09:30',
        ])->assertStatus(400);

        $saturday = DB::table('jadwal_umum')->insertGetId([
            'id_instruktur' => $this->ani->id_instruktur, 'id_kelas' => $this->yoga->id_kelas,
            'hari' => 'saturday', 'jam' => '15:00:00',
        ], 'id_jadwal_umum');
        $today = $this->sessionOn(Carbon::today(), $saturday);
        DB::table('jadwal_harian')->where('id_jadwal_harian', $today)->update(['status' => 1]);

        $this->postJson('/api/presensiInstruktur', [
            'id_jadwal_harian' => $today, 'mulai_kelas' => '15:30', 'selesai_kelas' => '16:30',
        ])->assertStatus(400);

        $this->assertSame(0, DB::table('presensi_instruktur')->count());
    }

    #[Group('FR-DEP-03')]
    public function test_qa_09_two_equal_top_ups_on_one_day_are_two_history_rows()
    {
        $member = $this->member(0);
        Sanctum::actingAs($this->pegawai(3));
        $this->postJson('/api/depositReguler', ['id_member' => $member->id_member, 'deposit' => 100000])->assertStatus(201);
        $this->postJson('/api/depositReguler', ['id_member' => $member->id_member, 'deposit' => 100000])->assertStatus(201);

        Sanctum::actingAs($member);
        $this->getJson("/api/historyMemberTransaksi/{$member->id_member}")
            ->assertOk()->assertJsonCount(2, 'data');
    }

    #[Group('FR-SCH-04')]
    public function test_qa_10_a_session_with_several_leave_requests_is_listed_once()
    {
        $session = $this->sessionOn(Carbon::today()->addDays(3));
        foreach ([2, 1] as $konfirmasi) {
            DB::table('izin')->insert([
                'id_instruktur' => $this->ani->id_instruktur, 'id_jadwal_harian' => $session,
                'detail_izin' => 'Urusan keluarga', 'tanggal_izin' => Carbon::today()->addDays(3)->toDateString(),
                'konfirmasi' => $konfirmasi,
            ]);
        }

        Sanctum::actingAs($this->member());
        $rows = collect($this->getJson('/api/jadwalHarian')->assertOk()->json('data'));
        $this->assertSame(1, $rows->where('id_jadwal_harian', $session)->count());
    }

    #[Group('FR-SCH-01')]
    public function test_qa_11_editing_a_weekly_entry_keeps_generated_sessions_where_they_were()
    {
        $session = $this->sessionOn(Carbon::tomorrow());

        Sanctum::actingAs($this->pegawai(2));
        $this->putJson("/api/jadwalUmum/{$this->umum}", ['hari' => 'friday', 'jam' => '18:00'])->assertOk();

        $this->getJson("/api/jadwalHarian/{$session}")->assertOk()
            ->assertJsonPath('data.jam', '08:00:00')
            ->assertJsonPath('data.hari', Carbon::tomorrow()->toDateString());
    }

    #[Group('FR-ATT-06')]
    public function test_qa_12_instructor_history_shows_only_own_approved_leave()
    {
        $budi = Instruktur::factory()->create(['nama_instruktur' => 'Budi']);
        $own = $this->sessionOn(Carbon::today()->addDays(3));
        $rejected = $this->sessionOn(Carbon::today()->addDays(10));
        $izin = fn (int $who, int $session, int $konfirmasi) => DB::table('izin')->insert([
            'id_instruktur' => $who, 'id_jadwal_harian' => $session, 'detail_izin' => "izin {$konfirmasi}",
            'tanggal_izin' => Carbon::today()->toDateString(), 'konfirmasi' => $konfirmasi,
        ]);
        $izin($this->ani->id_instruktur, $own, 1);
        $izin($this->ani->id_instruktur, $rejected, 2);

        Sanctum::actingAs($budi);
        $this->getJson("/api/historyInstruktur/{$budi->id_instruktur}")->assertOk()->assertJsonCount(0, 'data');

        Sanctum::actingAs($this->ani);
        $this->getJson("/api/historyInstruktur/{$this->ani->id_instruktur}")->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.izin', 'izin 1');
    }

    #[Group('FR-BKG-02')]
    public function test_qa_13_upcoming_gym_bookings_leave_out_past_dates()
    {
        $member = $this->member();
        DB::table('booking_gym')->insert([
            ['id_member' => $member->id_member, 'tanggal' => '2026-12-11', 'slot_waktu' => '08:00', 'status' => 0],
            ['id_member' => $member->id_member, 'tanggal' => '2026-12-14', 'slot_waktu' => '08:00', 'status' => 0],
        ]);

        Sanctum::actingAs($member);
        $this->getJson("/api/bookingGym/{$member->id_member}")->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.tanggal', '2026-12-14');
    }

    #[Group('FR-RPT-01')]
    public function test_qa_15_bad_report_periods_answer_422()
    {
        Sanctum::actingAs($this->pegawai(2));
        $this->getJson('/api/laporanAktivitasGym/abc/2026')->assertStatus(422);
        $this->getJson('/api/laporanAktivitasGym/13/2026')->assertStatus(422);
        $this->getJson('/api/laporanPendapatan/abc')->assertStatus(422);
    }

    #[Group('FR-DEP-01')]
    public function test_qa_16_amounts_must_be_whole_rupiah_within_range()
    {
        $member = $this->member(0);
        Sanctum::actingAs($this->pegawai(3));
        $this->postJson('/api/depositReguler', ['id_member' => $member->id_member, 'deposit' => 1e14])->assertStatus(422);
        $this->postJson('/api/depositReguler', ['id_member' => $member->id_member, 'deposit' => 1.5])->assertStatus(422);

        Sanctum::actingAs($this->pegawai(1));
        $this->postJson('/api/kelas', ['nama_kelas' => 'Spin', 'tarif' => 1e15])->assertStatus(422);
    }

    #[Group('FR-MEM-01')]
    public function test_qa_17_username_and_email_uniqueness_ignores_case()
    {
        Member::factory()->create(['username' => 'm1', 'email' => 'm1@x.id']);
        Sanctum::actingAs($this->pegawai(3));

        $this->postJson('/api/member', [
            'nama_member' => 'Copy', 'alamat' => 'Jl. A', 'tanggal_lahir' => '2000-01-01',
            'telepon' => '081234567', 'email' => 'M1@X.ID', 'username' => 'M1', 'password' => 'password123',
        ])->assertStatus(422)->assertJsonValidationErrors(['email', 'username']);
    }

    #[Group('FR-SCH-04')]
    public function test_qa_18_a_missing_session_answers_404()
    {
        Sanctum::actingAs($this->pegawai(2));
        $this->getJson('/api/jadwalHarian/999999')->assertNotFound();
    }

    #[Group('FR-MEM-01')]
    #[Group('FR-ADM-02')]
    public function test_qa_21_future_birth_dates_and_bad_phone_numbers_are_refused()
    {
        Sanctum::actingAs($this->pegawai(3));
        $this->postJson('/api/member', [
            'nama_member' => 'Future', 'alamat' => 'Jl. A', 'tanggal_lahir' => '2090-01-01',
            'telepon' => 'abc!!', 'email' => 'f@x.id', 'username' => 'future', 'password' => 'password123',
        ])->assertStatus(422)->assertJsonValidationErrors(['tanggal_lahir', 'telepon']);

        Sanctum::actingAs($this->pegawai(1));
        $this->postJson('/api/instruktur', [
            'nama_instruktur' => 'Future', 'tanggal_lahir' => '2099-01-01',
            'username' => 'future_i', 'password' => 'password123',
        ])->assertStatus(422)->assertJsonValidationErrors(['tanggal_lahir']);
    }
}
