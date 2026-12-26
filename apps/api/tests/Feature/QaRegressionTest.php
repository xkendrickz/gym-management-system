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
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * The API bugs from the QA reports of 12 December (QA-02 to QA-21) and
 * 26 December 2026 (QA-24 on), each repeated as its report describes, so
 * none can come back.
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
        $this->getJson('/api/me/transaksi')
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
        $this->getJson('/api/me/riwayat')->assertOk()->assertJsonCount(0, 'data');

        Sanctum::actingAs($this->ani);
        $this->getJson('/api/me/riwayat')->assertOk()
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
        $this->getJson('/api/me/bookingGym')->assertOk()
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

    #[Group('FR-ATT-05')]
    public function test_qa_24_a_booking_is_absent_only_after_its_day()
    {
        $member = $this->member();
        $booking = $this->book($member, $this->sessionOn(Carbon::tomorrow()));
        $this->postJson('/api/bookingGym', ['tanggal' => Carbon::tomorrow()->toDateString(), 'slot_waktu' => '09:00'])->assertStatus(201);
        $statuses = fn () => array_column($this->getJson('/api/me/presensi')->assertOk()->json('data'), 'status');

        $this->assertSame(['Terdaftar', 'Terdaftar'], $statuses());

        // Still open on the day itself, absent the day after
        Carbon::setTestNow('2026-12-13 20:00:00');
        $this->assertSame(['Terdaftar', 'Terdaftar'], $statuses());
        Carbon::setTestNow('2026-12-14 00:01:00');
        $this->assertSame(['Tidak Hadir', 'Tidak Hadir'], $statuses());

        DB::table('booking_kelas')->where('id_booking_kelas', $booking)->update(['status' => 1]);
        $this->assertEqualsCanonicalizing(['Tidak Hadir', 'Hadir'], $statuses());
    }

    #[Group('FR-MEM-02')]
    public function test_qa_26_deleting_a_member_frees_and_refunds_upcoming_bookings()
    {
        $member = $this->member();
        $past = $this->book($member, $this->sessionOn(Carbon::tomorrow()));
        $upcoming = $this->book($member, $this->sessionOn(Carbon::today()->addDays(3)));
        $package = DB::table('deposit_paket')->insertGetId([
            'id_member' => $member->id_member, 'id_pegawai' => $this->pegawai(3)->id_pegawai, 'id_kelas' => $this->yoga->id_kelas,
            'no_struk' => '26.12.1', 'harga' => 500000, 'tanggal' => '2026-12-12', 'deposit' => 5,
            'jumlah_deposit_paket' => 6, 'berlaku_sampai' => '2027-01-13',
        ], 'id_deposit_paket');
        $paid = $this->book($member, $this->sessionOn(Carbon::today()->addDays(4)));
        $this->postJson('/api/bookingGym', ['tanggal' => '2026-12-14', 'slot_waktu' => '09:00'])->assertStatus(201);
        $this->postJson('/api/bookingGym', ['tanggal' => '2026-12-13', 'slot_waktu' => '09:00'])->assertStatus(201);

        // The first class and gym slot have started; the rest have not
        Carbon::setTestNow('2026-12-13 13:45:00');
        Sanctum::actingAs($this->pegawai(3));
        $this->deleteJson("/api/member/{$member->id_member}")->assertOk();

        $this->assertSoftDeleted('member', ['id_member' => $member->id_member]);
        $this->assertDatabaseHas('booking_kelas', ['id_booking_kelas' => $past, 'status' => 0]);
        $this->assertDatabaseHas('booking_kelas', ['id_booking_kelas' => $upcoming, 'status' => 2]);
        $this->assertDatabaseHas('booking_kelas', ['id_booking_kelas' => $paid, 'status' => 2]);
        $this->assertSame([0, 2], DB::table('booking_gym')->orderBy('tanggal')->pluck('status')->map(fn ($s) => (int) $s)->all());
        // 850.000 less the class that has started
        $this->assertEquals(750000, Member::withTrashed()->find($member->id_member)->sisa_deposit_reguler);
        $this->assertEquals(6, DB::table('deposit_paket')->where('id_deposit_paket', $package)->value('jumlah_deposit_paket'));
    }

    #[Group('FR-ADM-01')]
    public function test_qa_27_the_last_admin_cannot_be_deleted_or_demoted()
    {
        $admin = $this->pegawai(1);
        Sanctum::actingAs($admin);
        $edit = fn (int $role) => ['nama_pegawai' => 'Staff', 'username' => $admin->username, 'id_role' => $role];

        $this->deleteJson("/api/pegawai/{$admin->id_pegawai}")->assertStatus(409);
        $this->putJson("/api/pegawai/{$admin->id_pegawai}", $edit(3))->assertStatus(409);
        $this->putJson("/api/pegawai/{$admin->id_pegawai}", $edit(1))->assertOk();
        $this->assertDatabaseHas('pegawai', ['id_pegawai' => $admin->id_pegawai, 'id_role' => 1, 'deleted_at' => null]);

        // With a second admin either one may go
        $this->pegawai(1);
        $this->putJson("/api/pegawai/{$admin->id_pegawai}", $edit(3))->assertOk();
    }

    private function slot(string $hari, string $jam, ?Instruktur $by = null, ?Kelas $kelas = null): int
    {
        return DB::table('jadwal_umum')->insertGetId([
            'id_instruktur' => ($by ?? $this->ani)->id_instruktur, 'id_kelas' => ($kelas ?? $this->yoga)->id_kelas,
            'hari' => $hari, 'jam' => $jam,
        ], 'id_jadwal_umum');
    }

    private function izin(int $session, int $konfirmasi = 0): int
    {
        return DB::table('izin')->insertGetId([
            'id_instruktur' => $this->ani->id_instruktur, 'id_jadwal_harian' => $session, 'detail_izin' => 'Sakit',
            'tanggal_izin' => DB::table('jadwal_harian')->where('id_jadwal_harian', $session)->value('hari'),
            'konfirmasi' => $konfirmasi,
        ], 'id_izin');
    }

    #[Group('FR-MEM-01')]
    public function test_qa_30_a_member_number_comes_from_the_members_own_id()
    {
        Sanctum::actingAs($this->pegawai(3));
        $member = $this->postJson('/api/member', [
            'nama_member' => 'Budi', 'alamat' => 'Jl. A', 'tanggal_lahir' => '2000-01-01',
            'telepon' => '081234567', 'email' => 'budi@x.id', 'username' => 'budi', 'password' => 'password123',
        ])->assertStatus(201)->json('data');

        $this->assertSame("26.12.{$member['id_member']}", $member['member_id']);
    }

    #[Group('FR-ADM-03')]
    #[Group('FR-ADM-04')]
    public function test_qa_32_a_class_with_usable_packages_cannot_be_deleted()
    {
        $spin = Kelas::create(['nama_kelas' => 'Spin', 'tarif' => 100000]);
        $paket = DB::table('deposit_paket')->insertGetId([
            'id_member' => $this->member()->id_member, 'id_pegawai' => $this->pegawai(3)->id_pegawai, 'id_kelas' => $spin->id_kelas,
            'no_struk' => '26.12.1', 'harga' => 500000, 'tanggal' => '2026-12-12', 'deposit' => 5,
            'jumlah_deposit_paket' => 6, 'berlaku_sampai' => '2027-01-13',
        ], 'id_deposit_paket');

        Sanctum::actingAs($this->pegawai(1));
        $this->deleteJson("/api/kelas/{$spin->id_kelas}")->assertStatus(409);

        DB::table('deposit_paket')->where('id_deposit_paket', $paket)->update(['jumlah_deposit_paket' => 0]);
        $this->deleteJson("/api/kelas/{$spin->id_kelas}")->assertOk();
    }

    #[Group('FR-ADM-02')]
    #[Group('FR-ADM-04')]
    public function test_qa_33_an_instructor_who_still_substitutes_cannot_be_deleted()
    {
        $cici = Instruktur::factory()->create(['nama_instruktur' => 'Cici']);
        $session = $this->sessionOn(Carbon::tomorrow());
        $set = fn (array $values) => DB::table('jadwal_harian')->where('id_jadwal_harian', $session)->update($values);
        $set(['status' => 2, 'id_instruktur_pengganti' => $cici->id_instruktur]);

        Sanctum::actingAs($this->pegawai(1));
        $this->deleteJson("/api/instruktur/{$cici->id_instruktur}")->assertStatus(409);

        $set(['status' => 1, 'id_instruktur_pengganti' => null]);
        $this->deleteJson("/api/instruktur/{$cici->id_instruktur}")->assertOk();
    }

    #[Group('FR-SCH-03')]
    #[Group('FR-ATT-04')]
    public function test_qa_34_a_session_with_attendance_cannot_be_changed()
    {
        $session = $this->sessionOn(Carbon::today(), $this->slot('saturday', '08:00:00'));
        $cici = Instruktur::factory()->create();
        Sanctum::actingAs($this->pegawai(2));
        $this->postJson('/api/presensiInstruktur', [
            'id_jadwal_harian' => $session, 'mulai_kelas' => '08:00', 'selesai_kelas' => '09:00',
        ])->assertStatus(201);

        $this->putJson("/api/jadwalHarian/{$session}", ['status' => 'Libur'])->assertStatus(409);
        $this->putJson("/api/jadwalHarian/{$session}", [
            'status' => 'Digantikan', 'id_instruktur_pengganti' => $cici->id_instruktur,
        ])->assertStatus(409);
        $this->assertDatabaseHas('jadwal_harian', ['id_jadwal_harian' => $session, 'status' => 0]);
    }

    #[Group('FR-ATT-04')]
    public function test_qa_35_instructor_attendance_refuses_times_that_have_not_happened()
    {
        $session = $this->sessionOn(Carbon::today(), $this->slot('saturday', '13:00:00'));
        Sanctum::actingAs($this->pegawai(2));
        $body = fn (string $selesai) => ['id_jadwal_harian' => $session, 'mulai_kelas' => '13:00', 'selesai_kelas' => $selesai];

        $this->postJson('/api/presensiInstruktur', $body('14:00'))->assertStatus(400); // it is 13:45
        $this->assertSame(0, DB::table('presensi_instruktur')->count());
        $this->postJson('/api/presensiInstruktur', $body('13:45'))->assertStatus(201);
    }

    #[Group('FR-ATT-04')]
    public function test_qa_35_instructor_attendance_can_be_corrected_the_same_day()
    {
        $session = $this->sessionOn(Carbon::today(), $this->slot('saturday', '08:00:00'));
        $times = fn (string $mulai, string $selesai = '09:00') => ['mulai_kelas' => $mulai, 'selesai_kelas' => $selesai];
        Sanctum::actingAs($this->pegawai(2));
        $url = "/api/presensiInstruktur/{$session}";

        $this->putJson($url, $times('08:00'))->assertNotFound();
        $this->postJson('/api/presensiInstruktur', ['id_jadwal_harian' => $session] + $times('08:50'))
            ->assertStatus(201)->assertJsonPath('data.terlambat_menit', 50);

        $this->putJson($url, $times('08:05'))->assertOk()->assertJsonPath('data.terlambat_menit', 5);
        $this->putJson($url, $times('08:05', '14:00'))->assertStatus(400);
        $this->assertSame(1, DB::table('presensi_instruktur')->count());

        Carbon::setTestNow('2026-12-13 08:00:00');
        $this->putJson($url, $times('08:00'))->assertStatus(400);
        $this->assertDatabaseHas('presensi_instruktur', ['id_jadwal_harian' => $session, 'terlambat_menit' => 5]);
    }

    #[Group('FR-ADM-01')]
    #[Group('FR-ADM-02')]
    #[Group('FR-MEM-02')]
    public function test_qa_36_a_new_password_signs_the_account_out_everywhere_else()
    {
        $admin = $this->pegawai(1);
        $member = $this->member();
        foreach ([$this->ani, $member, $admin] as $account) {
            $account->createToken('old');
        }
        $own = $admin->createToken('web');
        $asAdmin = fn () => $this->withToken($own->plainTextToken);

        $asAdmin()->putJson("/api/instruktur/{$this->ani->id_instruktur}", [
            'nama_instruktur' => 'Ani', 'tanggal_lahir' => '1990-01-01', 'username' => 'ani',
        ])->assertOk();
        $this->assertSame(1, $this->ani->tokens()->count());

        $asAdmin()->putJson("/api/instruktur/{$this->ani->id_instruktur}", [
            'nama_instruktur' => 'Ani', 'tanggal_lahir' => '1990-01-01', 'username' => 'ani', 'password' => 'password456',
        ])->assertOk();
        $this->assertSame(0, $this->ani->tokens()->count());

        // The admin who changes their own password stays signed in here
        $asAdmin()->putJson("/api/pegawai/{$admin->id_pegawai}", [
            'nama_pegawai' => 'Staff', 'username' => $admin->username, 'id_role' => 1, 'password' => 'password456',
        ])->assertOk();
        $this->assertSame([$own->accessToken->getKey()], $admin->tokens()->pluck('id')->all());

        Sanctum::actingAs($this->pegawai(3));
        $this->putJson("/api/member/{$member->id_member}", [
            'nama_member' => 'Budi', 'alamat' => 'Jl. A', 'tanggal_lahir' => '2000-01-01',
            'telepon' => '081234567', 'email' => 'budi@x.id', 'password' => 'password456',
        ])->assertOk();
        $this->assertSame(0, $member->tokens()->count());
    }

    #[Group('FR-BKG-03')]
    public function test_qa_37_a_member_cannot_book_two_classes_that_overlap()
    {
        $dewi = Instruktur::factory()->create();
        $zumba = Kelas::create(['nama_kelas' => 'Zumba', 'tarif' => 100000]);
        $at = fn (string $jam) => $this->sessionOn(Carbon::tomorrow(), $this->slot('sunday', $jam, $dewi, $zumba));
        $member = $this->member();
        $first = $this->book($member, $this->sessionOn(Carbon::tomorrow())); // Yoga 08:00

        $clash = $at('08:30:00');
        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $clash])->assertStatus(409)
            ->assertJsonPath('message', 'Member sudah booking Yoga pukul 08:00 yang waktunya bentrok.');
        $this->assertEquals(750000, $member->fresh()->sisa_deposit_reguler);

        // A class right after is fine, and so is 08:30 once the first is cancelled
        $this->book($member, $at('09:30:00'));
        $this->deleteJson("/api/bookingKelas/{$first}")->assertOk();
        $this->book($member, $clash);
    }

    #[Group('FR-SCH-04')]
    #[Group('NFR-SEC-03')]
    public function test_qa_38_members_do_not_see_why_an_instructor_is_on_leave()
    {
        $session = $this->sessionOn(Carbon::tomorrow());
        DB::table('jadwal_harian')->where('id_jadwal_harian', $session)->update(['status' => 1]);
        $this->izin($session, 1);
        $reason = fn ($user) => Sanctum::actingAs($user)
            ? $this->getJson("/api/jadwalHarian/{$session}")->assertOk()->json('data.keterangan') : null;

        $this->assertNull($reason($this->member()));
        $this->assertNull($reason(Instruktur::factory()->create()));
        $this->assertSame('Sakit', $reason($this->ani));
        $this->assertSame('Sakit', $reason($this->pegawai(2)));
    }

    #[Group('FR-RPT-04')]
    #[Group('FR-LEV-03')]
    public function test_qa_39_leave_no_longer_counts_once_the_instructor_teaches_after_all()
    {
        $cici = Instruktur::factory()->create(['nama_instruktur' => 'Cici']);
        $session = $this->sessionOn(Carbon::tomorrow());
        $izin = $this->izin($session);
        $mo = $this->pegawai(2);
        Sanctum::actingAs($mo);
        $this->putJson("/api/izin/{$izin}", ['konfirmasi' => 1, 'id_instruktur_pengganti' => $cici->id_instruktur])->assertOk();
        $libur = fn () => collect($this->getJson('/api/laporanKinerjaInstruktur/12/2026')->assertOk()->json('data'))
            ->firstWhere('nama_instruktur', 'Ani')['jumlah_libur'];
        $this->assertSame(1, $libur());

        $this->putJson("/api/jadwalHarian/{$session}", ['status' => 'Normal'])->assertOk()
            ->assertJsonPath('data.keterangan', null);
        $this->assertSame(0, $libur());
        $this->assertDatabaseHas('izin', ['id_izin' => $izin, 'konfirmasi' => 2]);

        // And they may ask again
        Sanctum::actingAs($this->ani);
        $this->postJson('/api/izin', ['id_jadwal_harian' => $session, 'detail_izin' => 'Sakit lagi'])->assertStatus(201);
    }

    #[Group('NFR-USE-01')]
    public function test_qa_40_validation_messages_are_indonesian()
    {
        Sanctum::actingAs($this->pegawai(3));
        $this->postJson('/api/member', [])->assertStatus(422)
            ->assertJsonPath('errors.nama_member.0', 'Nama member wajib diisi.')
            ->assertJsonPath('errors.telepon.0', 'Nomor telepon wajib diisi.');

        $bad = [
            ['member', ['nama_member' => ['x'], 'alamat' => 1, 'tanggal_lahir' => 'x', 'telepon' => '1', 'email' => 'x', 'username' => str_repeat('a', 300), 'password' => 'x']],
            ['member', ['tanggal_lahir' => '1800-01-01']],
            ['member', ['tanggal_lahir' => '2090-01-01']],
            ['aktivasi', ['id_member' => 'abc']],
            ['aktivasi', ['id_member' => 999]],
            ['depositReguler', ['deposit' => 1.5]],
            ['depositReguler', ['deposit' => 'x']],
            ['depositReguler', ['deposit' => 0]],
            ['depositReguler', ['deposit' => 1e14]],
            ['depositKelas', ['deposit' => 7]],
        ];
        foreach ($bad as [$url, $body]) {
            $this->assertIndonesian($this->postJson("/api/{$url}", $body)->assertStatus(422)->json('errors'));
        }

        Sanctum::actingAs($this->pegawai(1));
        $this->assertIndonesian($this->postJson('/api/pegawai', ['id_role' => 9])->assertStatus(422)->json('errors'));

        Sanctum::actingAs($this->pegawai(2));
        $this->assertIndonesian($this->postJson('/api/presensiInstruktur', ['mulai_kelas' => '9', 'selesai_kelas' => '08:00'])->json('errors'));
        $this->assertIndonesian($this->postJson('/api/presensiInstruktur', ['mulai_kelas' => '09:00', 'selesai_kelas' => '08:00'])->json('errors'));
        $this->assertIndonesian($this->postJson('/api/jadwalUmum', ['hari' => 'x', 'jam' => 'x', 'id_kelas' => 'x'])->json('errors'));
    }

    private function assertIndonesian(array $errors): void
    {
        foreach ($errors as $field => $messages) {
            foreach ($messages as $message) {
                $this->assertDoesNotMatchRegularExpression('/\\b(The|field|must|required|invalid|selected)\\b|_|validation\\./', $message, $field);
            }
        }
    }

    #[Group('NFR-SEC-03')]
    public function test_qa_41_ids_that_are_not_numbers_and_long_usernames_are_refused()
    {
        Sanctum::actingAs($this->pegawai(3));
        $this->getJson('/api/member/abc')->assertNotFound()->assertJsonPath('message', 'Data tidak ditemukan.');
        $this->getJson('/api/member/999999')->assertNotFound()->assertJsonPath('message', 'Data tidak ditemukan.');
        $this->getJson('/api/member/99999999999999999999')->assertNotFound();
        $this->postJson('/api/aktivasi', ['id_member' => 'abc'])->assertStatus(422)->assertJsonValidationErrors(['id_member']);

        $this->postJson('/api/login', ['username' => str_repeat('a', 300), 'password' => 'x'])->assertStatus(422);
        $this->postJson('/api/login', ['username' => str_repeat('a', 255), 'password' => 'x'])->assertStatus(401);
    }

    #[Group('FR-LEV-03')]
    public function test_qa_42_an_instructor_on_leave_cannot_be_their_own_substitute()
    {
        // Ani substitutes in a class of Cici, and asks leave for it
        $cici = Instruktur::factory()->create();
        $session = $this->sessionOn(Carbon::tomorrow(), $this->slot('sunday', '15:00:00', $cici));
        DB::table('jadwal_harian')->where('id_jadwal_harian', $session)
            ->update(['status' => 2, 'id_instruktur_pengganti' => $this->ani->id_instruktur]);
        $izin = $this->izin($session);

        Sanctum::actingAs($this->pegawai(2));
        $this->putJson("/api/izin/{$izin}", ['konfirmasi' => 1, 'id_instruktur_pengganti' => $this->ani->id_instruktur])->assertStatus(400);
        $this->assertDatabaseHas('izin', ['id_izin' => $izin, 'konfirmasi' => 0]);
    }

    #[Group('FR-LEV-02')]
    public function test_qa_43_pending_leave_can_be_approved_after_the_class_was_made_libur()
    {
        $session = $this->sessionOn(Carbon::tomorrow());
        $izin = $this->izin($session);
        Sanctum::actingAs($this->pegawai(2));
        $this->putJson("/api/jadwalHarian/{$session}", ['status' => 'Libur'])->assertOk();

        $this->putJson("/api/izin/{$izin}", ['konfirmasi' => 1])->assertOk();
        $this->assertDatabaseHas('izin', ['id_izin' => $izin, 'konfirmasi' => 1]);
        $this->assertDatabaseHas('jadwal_harian', ['id_jadwal_harian' => $session, 'status' => 1]);
    }

    #[Group('FR-BKG-02')]
    public function test_qa_44_a_gym_booking_stays_listed_after_check_in()
    {
        $member = $this->member();
        DB::table('booking_gym')->insert([
            ['id_member' => $member->id_member, 'tanggal' => '2026-12-12', 'slot_waktu' => '13:00:00', 'status' => 1],
            ['id_member' => $member->id_member, 'tanggal' => '2026-12-13', 'slot_waktu' => '13:00:00', 'status' => 2],
        ]);

        Sanctum::actingAs($member);
        $this->getJson('/api/me/bookingGym')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 1);
    }

    #[Group('FR-ADM-02')]
    #[Group('FR-ADM-03')]
    #[Group('FR-SCH-01')]
    public function test_qa_46_names_times_usernames_and_birth_dates_must_make_sense()
    {
        Sanctum::actingAs($this->pegawai(1));
        $this->postJson('/api/kelas', ['nama_kelas' => 'yoga', 'tarif' => 1])->assertStatus(422)->assertJsonValidationErrors(['nama_kelas']);
        $this->putJson("/api/kelas/{$this->yoga->id_kelas}", ['nama_kelas' => 'YOGA', 'tarif' => 1])->assertOk();

        $new = ['nama_instruktur' => 'Dewi', 'tanggal_lahir' => '1995-01-01', 'username' => 'dewi', 'password' => 'password123'];
        foreach (['de wi', "dewi\u{1F600}", 'déwi'] as $username) {
            $this->postJson('/api/instruktur', ['username' => $username] + $new)->assertStatus(422)->assertJsonValidationErrors(['username']);
        }
        $this->postJson('/api/instruktur', ['tanggal_lahir' => '2026-12-11'] + $new)->assertStatus(422)->assertJsonValidationErrors(['tanggal_lahir']);
        $this->postJson('/api/instruktur', ['username' => 'dewi.k_2@x-y.id'] + $new)->assertStatus(201);

        // An older username keeps working until it is changed
        DB::table('instruktur')->where('id_instruktur', $this->ani->id_instruktur)->update(['username' => 'ani lama']);
        $this->putJson("/api/instruktur/{$this->ani->id_instruktur}", ['username' => 'ani lama', 'password' => null] + $new)->assertOk();

        Sanctum::actingAs($this->pegawai(2));
        $slot = fn (string $jam) => ['hari' => 'monday', 'jam' => $jam, 'id_kelas' => $this->yoga->id_kelas, 'id_instruktur' => $this->ani->id_instruktur];
        $this->postJson('/api/jadwalUmum', $slot('03:00'))->assertStatus(422)->assertJsonValidationErrors(['jam']);
        $this->postJson('/api/jadwalUmum', $slot('06:00'))->assertStatus(201);
        $this->postJson('/api/jadwalUmum', $slot('21:00'))->assertStatus(201);
    }

    #[Group('FR-SCH-01')]
    #[Group('FR-SCH-03')]
    public function test_qa_47_an_instructor_cannot_teach_classes_that_overlap()
    {
        Sanctum::actingAs($this->pegawai(2));
        $slot = fn (string $jam) => ['hari' => 'sunday', 'jam' => $jam, 'id_kelas' => $this->yoga->id_kelas, 'id_instruktur' => $this->ani->id_instruktur];
        $this->postJson('/api/jadwalUmum', $slot('08:30'))->assertStatus(422);
        $this->postJson('/api/jadwalUmum', $slot('07:30'))->assertStatus(422);
        $this->postJson('/api/jadwalUmum', $slot('09:00'))->assertStatus(201);
        $this->putJson("/api/jadwalUmum/{$this->umum}", ['hari' => 'sunday', 'jam' => '07:45'])->assertOk();

        // Nor substitute in one
        $this->sessionOn(Carbon::tomorrow());
        $other = $this->sessionOn(Carbon::tomorrow(), $this->slot('sunday', '08:15:00', Instruktur::factory()->create()));
        $this->putJson("/api/jadwalHarian/{$other}", [
            'status' => 'Digantikan', 'id_instruktur_pengganti' => $this->ani->id_instruktur,
        ])->assertStatus(400);
    }

    #[Group('FR-BKG-01')]
    public function test_qa_48_gym_slots_past_the_booking_horizon_are_not_available()
    {
        Sanctum::actingAs($this->member());
        $free = fn (int $days) => collect($this->getJson('/api/bookingGym/slots?tanggal=' . Carbon::today()->addDays($days)->toDateString())
            ->assertOk()->json('data'))->where('tersedia', true)->count();

        $this->assertSame(7, $free(7));
        $this->assertSame(0, $free(8));
    }

    #[Group('NFR-PRF-01')]
    public function test_qa_49_search_takes_wildcards_as_plain_characters()
    {
        Member::factory()->create(['nama_member' => 'Budi', 'username' => 'budi', 'email' => 'budi@x.id']);
        Member::factory()->create(['nama_member' => 'Diskon 50%!', 'username' => 'a_b', 'email' => 'ab@x.id']);
        Sanctum::actingAs($this->pegawai(3));
        $found = fn (string $term) => $this->getJson('/api/member?search=' . urlencode($term))->assertOk()->json('meta.total');

        $this->assertSame([1, 1, 1, 2], [$found('%'), $found('_'), $found('50%!'), $found('x.id')]);
    }

    #[Group('FR-SCH-02')]
    public function test_qa_53_a_slot_moved_to_another_day_is_not_generated_twice_in_one_week()
    {
        Sanctum::actingAs($this->pegawai(2));
        $this->postJson('/api/jadwalHarian')->assertJsonPath('data.dibuat', 1); // Sunday 13
        $this->putJson("/api/jadwalUmum/{$this->umum}", ['hari' => 'friday', 'jam' => '08:00'])->assertOk();
        $this->postJson('/api/jadwalHarian')->assertJsonPath('data.dibuat', 0);

        // The new day starts once the old session is over
        Carbon::setTestNow('2026-12-13 13:45:00');
        $this->postJson('/api/jadwalHarian')->assertJsonPath('data.dibuat', 1);
        $this->assertSame(['2026-12-13', '2026-12-18'], DB::table('jadwal_harian')->orderBy('hari')->pluck('hari')->all());
    }

    #[Group('FR-SCH-02')]
    public function test_qa_53_a_moved_slot_is_generated_at_once_when_the_old_session_is_libur()
    {
        Sanctum::actingAs($this->pegawai(2));
        $session = $this->sessionOn(Carbon::tomorrow());
        $this->putJson("/api/jadwalHarian/{$session}", ['status' => 'Libur'])->assertOk();
        $this->putJson("/api/jadwalUmum/{$this->umum}", ['hari' => 'friday', 'jam' => '08:00'])->assertOk();
        $this->postJson('/api/jadwalHarian')->assertJsonPath('data.dibuat', 1);
    }

    public function test_qa_54_business_rule_refusals_are_not_logged_as_errors()
    {
        Exceptions::fake();
        Sanctum::actingAs($this->member());
        $this->postJson('/api/bookingGym', ['tanggal' => '2026-12-11', 'slot_waktu' => '09:00'])->assertStatus(400);
        Exceptions::assertNothingReported();
    }
}
