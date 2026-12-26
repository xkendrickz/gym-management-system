<?php

namespace Tests\Feature;

use App\Models\Instruktur;
use App\Models\JadwalHarian;
use App\Models\JadwalUmum;
use App\Models\Kelas;
use App\Models\Member;
use App\Models\Pegawai;
use App\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * FR-SCH, FR-LEV, FR-BKG and FR-ATT rules from the DPPL review.
 */
class ScheduleLeaveTest extends TestCase
{
    use RefreshDatabase;

    private Instruktur $instruktur;

    private Kelas $kelas;

    private int $umum;

    protected function setUp(): void
    {
        parent::setUp();
        $this->instruktur = Instruktur::factory()->create(['nama_instruktur' => 'Ani']);
        $this->kelas = Kelas::create(['nama_kelas' => 'Yoga', 'tarif' => 50000]);
        $this->umum = DB::table('jadwal_umum')->insertGetId([
            'id_instruktur' => $this->instruktur->id_instruktur,
            'id_kelas'      => $this->kelas->id_kelas,
            'hari'          => 'monday',
            'jam'           => '09:00:00',
        ], 'id_jadwal_umum');
    }

    private function mo(): Pegawai
    {
        return Pegawai::create([
            'nama_pegawai' => 'MO', 'username' => 'mo_' . uniqid(),
            'password' => Hash::make('password'), 'id_role' => 2,
        ]);
    }

    private function sessionOn(Carbon $date, ?int $umum = null): int
    {
        return $this->insertSession([
            'id_jadwal_umum' => $umum ?? $this->umum,
            'hari'           => $date->toDateString(),
        ], 'id_jadwal_harian');
    }

    private function paket(Member $member, int $sisa, Carbon $until): int
    {
        return DB::table('deposit_paket')->insertGetId([
            'id_member' => $member->id_member, 'id_pegawai' => $this->mo()->id_pegawai,
            'id_kelas' => $this->kelas->id_kelas, 'no_struk' => uniqid(), 'harga' => 250000,
            'tanggal' => Carbon::today()->toDateString(), 'deposit' => 5,
            'jumlah_deposit_paket' => $sisa, 'berlaku_sampai' => $until->toDateString(),
        ], 'id_deposit_paket');
    }

    private function book(Member $member, int $harian): int
    {
        Sanctum::actingAs($member);

        return $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $harian])
            ->assertStatus(201)->json('data.id_booking_kelas');
    }

    // ── Participants ──

    #[Group('FR-SCH-04')]
    public function test_staff_see_who_booked_a_session_also_after_it_became_libur()
    {
        $harian = $this->sessionOn(Carbon::today()->addDays(3));
        $budi = Member::factory()->create(['nama_member' => 'Budi', 'telepon' => '0811', 'sisa_deposit_reguler' => 100000]);
        $ani = Member::factory()->create(['nama_member' => 'ani', 'telepon' => '0822', 'sisa_deposit_reguler' => 100000]);
        $batal = Member::factory()->create(['sisa_deposit_reguler' => 100000]);
        $this->book($budi, $harian);
        $this->book($ani, $harian);
        $this->deleteJson('/api/bookingKelas/' . $this->book($batal, $harian))->assertOk();

        Sanctum::actingAs($this->mo());
        $this->getJson("/api/jadwalHarian/{$harian}")->assertJsonPath('data.jumlah_peserta', 2);
        $this->getJson("/api/jadwalHarian/{$harian}/peserta")
            ->assertOk()
            ->assertJsonPath('data.*.nama_member', ['ani', 'Budi'])
            ->assertJsonPath('data.*.telepon', ['0822', '0811']);

        $this->putJson("/api/jadwalHarian/{$harian}", ['status' => 'Libur'])
            ->assertOk()
            ->assertJsonPath('data.jumlah_peserta', 2)
            ->assertJsonPath('data.sisa_tempat', config('gym.kelas.capacity'));
        $this->getJson("/api/jadwalHarian/{$harian}/peserta")->assertJsonPath('data.*.status', [3, 3]);
    }

    #[Group('FR-SCH-04')]
    public function test_members_and_instructors_cannot_read_phone_numbers()
    {
        $harian = $this->sessionOn(Carbon::today()->addDay());

        foreach ([Member::factory()->create(), $this->instruktur] as $user) {
            Sanctum::actingAs($user);
            $this->getJson("/api/jadwalHarian/{$harian}/peserta")->assertForbidden();
        }
    }

    // ── Generating sessions ──

    #[Group('FR-SCH-02')]
    public function test_generating_the_week_twice_adds_nothing()
    {
        Sanctum::actingAs($this->mo());

        $this->postJson('/api/jadwalHarian')->assertStatus(201)->assertJsonPath('data.dibuat', 1);
        $this->postJson('/api/jadwalHarian')->assertStatus(201)->assertJsonPath('data.dibuat', 0);
        Artisan::call('jadwal:generate');

        $this->assertSame(1, DB::table('jadwal_harian')->count());
        $this->assertSame(Carbon::MONDAY, Carbon::parse(DB::table('jadwal_harian')->value('hari'))->dayOfWeek);
    }

    #[Group('FR-SCH-02')]
    public function test_generation_is_scheduled_every_night()
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command, 'jadwal:generate'));

        $this->assertSame('10 0 * * *', $event->expression);
    }

    #[Group('FR-SCH-02')]
    #[Group('FR-SCH-04')]
    public function test_nightly_generation_keeps_seven_days_open_for_booking()
    {
        $from = Carbon::today()->next(Carbon::SUNDAY);
        foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $hari) {
            JadwalUmum::firstOrCreate(['hari' => $hari], [
                'id_kelas' => $this->kelas->id_kelas, 'id_instruktur' => $this->instruktur->id_instruktur, 'jam' => '08:00:00',
            ]);
        }

        // A full week on Sunday, then one more day each night
        $schedule = app(ScheduleService::class);
        $this->assertSame(7, $schedule->generateWeek($from));
        for ($night = 1; $night <= 6; $night++) {
            $today = $from->copy()->addDays($night);
            $this->assertSame(1, $schedule->generateWeek($today));
            $this->assertSame(7, JadwalHarian::whereBetween('hari', [
                $today->copy()->addDay()->toDateString(), $today->copy()->addDays(7)->toDateString(),
            ])->count());
        }
    }

    // ── Leave requests ──

    #[Group('FR-LEV-02')]
    public function test_a_leave_request_shows_how_many_members_booked_the_session()
    {
        $session = $this->sessionOn(Carbon::today()->addDays(3));
        Sanctum::actingAs($this->instruktur);
        $this->postJson('/api/izin', ['id_jadwal_harian' => $session, 'detail_izin' => 'Sakit'])
            ->assertCreated()->assertJsonPath('data.jumlah_booking', 0);

        foreach (range(1, 2) as $i) {
            $this->book(Member::factory()->create(['status' => 1, 'masa_aktif' => Carbon::today()->addYear(), 'sisa_deposit_reguler' => 100000]), $session);
        }
        $cancelled = $this->book(Member::factory()->create(['status' => 1, 'masa_aktif' => Carbon::today()->addYear(), 'sisa_deposit_reguler' => 100000]), $session);
        $this->deleteJson("/api/bookingKelas/{$cancelled}")->assertOk();

        Sanctum::actingAs($this->mo());
        $this->getJson('/api/izin?konfirmasi=0')->assertJsonPath('data.0.jumlah_booking', 2);
    }

    #[Group('FR-LEV-01')]
    #[Group('NFR-SEC-03')]
    public function test_instructor_can_ask_leave_only_for_own_future_sessions()
    {
        $other = Instruktur::factory()->create();
        $future = $this->sessionOn(Carbon::today()->addDays(3));
        $today = $this->sessionOn(Carbon::today());

        Sanctum::actingAs($other);
        $this->postJson('/api/izin', ['id_jadwal_harian' => $future, 'detail_izin' => 'x'])->assertStatus(403);

        Sanctum::actingAs($this->instruktur);
        $this->postJson('/api/izin', ['id_jadwal_harian' => $today, 'detail_izin' => 'Sakit'])->assertStatus(400);

        $this->postJson('/api/izin', [
            'id_jadwal_harian' => $future, 'detail_izin' => 'Sakit', 'tanggal_izin' => '2020-01-01',
        ])->assertStatus(201)->assertJsonPath('data.tanggal_izin', Carbon::today()->addDays(3)->toDateString());

        // One open request per session
        $this->postJson('/api/izin', ['id_jadwal_harian' => $future, 'detail_izin' => 'Lagi'])->assertStatus(409);
    }

    #[Group('FR-LEV-03')]
    public function test_approved_leave_without_substitute_cancels_and_refunds_bookings()
    {
        $date = Carbon::today()->addDays(3);
        $harian = $this->sessionOn($date);

        $reguler = Member::factory()->create(['sisa_deposit_reguler' => 100000]);
        $paketMember = Member::factory()->create();
        $paketId = $this->paket($paketMember, 6, $date);
        $this->book($reguler, $harian);
        $this->book($paketMember, $harian);

        // A newer package bought later must not receive the refund
        DB::table('deposit_paket')->where('id_deposit_paket', $paketId)->update(['berlaku_sampai' => $date->toDateString()]);
        $newer = $this->paket($paketMember, 0, $date->copy()->addMonth());

        $izin = DB::table('izin')->insertGetId([
            'id_instruktur' => $this->instruktur->id_instruktur, 'id_jadwal_harian' => $harian,
            'detail_izin' => 'Sakit', 'tanggal_izin' => $date->toDateString(), 'konfirmasi' => 0,
        ], 'id_izin');

        Sanctum::actingAs($mo = $this->mo());
        $this->putJson("/api/izin/{$izin}", ['konfirmasi' => 1])->assertOk();

        $this->assertDatabaseHas('jadwal_harian', ['id_jadwal_harian' => $harian, 'status' => 1]);
        $this->assertDatabaseHas('izin', ['id_izin' => $izin, 'konfirmasi' => 1, 'decided_by' => $mo->id_pegawai]);
        $this->assertEquals(100000, (float) $reguler->fresh()->sisa_deposit_reguler);
        $this->assertSame(6, (int) DB::table('deposit_paket')->where('id_deposit_paket', $paketId)->value('jumlah_deposit_paket'));
        $this->assertSame(0, (int) DB::table('deposit_paket')->where('id_deposit_paket', $newer)->value('jumlah_deposit_paket'));
        $this->assertSame(2, DB::table('booking_kelas')->where('status', 3)->count());

        // The app sees the session as Libur, with the reason
        $this->getJson("/api/jadwalHarian/{$harian}")
            ->assertJsonPath('data.keterangan', 'Sakit')
            ->assertJsonPath('data.status_jadwal', 1);

        // A decision is final
        $this->putJson("/api/izin/{$izin}", ['konfirmasi' => 2])->assertStatus(409);

        // Nobody can book a Libur session
        Sanctum::actingAs(Member::factory()->create(['sisa_deposit_reguler' => 100000]));
        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $harian])->assertStatus(400);
    }

    #[Group('FR-LEV-03')]
    public function test_approved_leave_with_substitute_hands_the_session_over()
    {
        $harian = $this->sessionOn(Carbon::today());
        DB::table('jadwal_harian')->where('id_jadwal_harian', $harian)
            ->update(['hari' => Carbon::today()->addDays(2)->toDateString()]);
        $budi = Instruktur::factory()->create(['nama_instruktur' => 'Budi']);
        $member = Member::factory()->create(['sisa_deposit_reguler' => 100000]);
        $booking = $this->book($member, $harian);

        $izin = DB::table('izin')->insertGetId([
            'id_instruktur' => $this->instruktur->id_instruktur, 'id_jadwal_harian' => $harian,
            'detail_izin' => 'Dinas', 'tanggal_izin' => Carbon::today()->toDateString(), 'konfirmasi' => 0,
        ], 'id_izin');

        Sanctum::actingAs($this->mo());
        $this->putJson("/api/izin/{$izin}", ['konfirmasi' => 1, 'id_instruktur_pengganti' => $budi->id_instruktur])
            ->assertOk();

        $this->getJson("/api/jadwalHarian/{$harian}")
            ->assertJsonPath('data.status', null) // still bookable in the app
            ->assertJsonPath('data.status_jadwal', 2)
            ->assertJsonPath('data.nama_instruktur', 'Budi')
            ->assertJsonPath('data.nama_instruktur_jadwal', 'Ani');

        // The booking stays and the substitute's schedule shows the session
        $this->assertDatabaseHas('booking_kelas', ['id_booking_kelas' => $booking, 'status' => 0]);
        $this->getJson("/api/jadwalHarian?id_instruktur={$budi->id_instruktur}")->assertJsonCount(1, 'data');
        $this->getJson("/api/jadwalHarian?id_instruktur={$this->instruktur->id_instruktur}")->assertJsonCount(0, 'data');

        // On the day, only the substitute can take attendance
        $this->travelTo(Carbon::today()->addDays(2)->setTime(8, 0));
        Sanctum::actingAs($this->instruktur);
        $this->putJson("/api/presensiKelas/{$booking}")->assertStatus(403);
        Sanctum::actingAs($budi);
        $this->getJson('/api/me/peserta')->assertJsonCount(1, 'data');
        $this->putJson("/api/presensiKelas/{$booking}")->assertOk();
    }

    #[Group('FR-LEV-01')]
    public function test_the_instructor_sees_what_became_of_their_leave_requests()
    {
        $budi = Instruktur::factory()->create(['nama_instruktur' => 'Budi']);
        $ids = [];
        foreach ([2, 3, 4, 5] as $days) {
            $ids[$days] = $this->sessionOn(Carbon::today()->addDays($days));
        }
        $this->sessionOn(Carbon::today()->addDays(9)); // outside the week

        Sanctum::actingAs($this->instruktur);
        $izin = [];
        foreach ([3, 4, 5] as $days) {
            $izin[$days] = $this->postJson('/api/izin', ['id_jadwal_harian' => $ids[$days], 'detail_izin' => 'Dinas'])
                ->assertStatus(201)->json('data.id_izin');
        }
        Sanctum::actingAs($this->mo());
        $this->putJson("/api/izin/{$izin[4]}", ['konfirmasi' => 2])->assertOk();
        $this->putJson("/api/izin/{$izin[5]}", ['konfirmasi' => 1, 'id_instruktur_pengganti' => $budi->id_instruktur])->assertOk();

        // None, pending, rejected and approved; the substituted session stays listed
        Sanctum::actingAs($this->instruktur);
        $mine = $this->getJson('/api/me/jadwal')->assertOk()->assertJsonCount(4, 'data');
        $this->assertSame([null, 0, 2, 1], array_column($mine->json('data'), 'status_izin'));
        $mine->assertJsonPath('data.3.nama_instruktur', 'Budi')->assertJsonPath('data.3.keterangan', 'Dinas');

        // A new request after a refusal counts, not the refused one
        $this->postJson('/api/izin', ['id_jadwal_harian' => $ids[4], 'detail_izin' => 'Sakit'])->assertStatus(201);
        $this->getJson('/api/me/jadwal')->assertJsonPath('data.2.status_izin', 0);

        // The substitute sees the session, but not whose leave it was
        Sanctum::actingAs($budi);
        $this->getJson('/api/me/jadwal')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status_izin', null)
            ->assertJsonPath('data.0.keterangan', null);

        Sanctum::actingAs(Member::factory()->create());
        $this->getJson('/api/me/jadwal')->assertStatus(403);
    }

    #[Group('FR-SCH-04')]
    public function test_sessions_tell_how_many_places_are_left()
    {
        $harian = $this->sessionOn(Carbon::today()->addDays(2));
        $first = $this->book(Member::factory()->create(['sisa_deposit_reguler' => 50000]), $harian);
        $this->book(Member::factory()->create(['sisa_deposit_reguler' => 50000]), $harian);
        $this->getJson('/api/jadwalHarian')->assertJsonPath('data.0.sisa_tempat', config('gym.kelas.capacity') - 2);

        // A cancelled booking gives its place back
        DB::table('booking_kelas')->where('id_booking_kelas', $first)->update(['status' => 2]);
        $this->getJson('/api/jadwalHarian')->assertJsonPath('data.0.sisa_tempat', config('gym.kelas.capacity') - 1);

        config(['gym.kelas.capacity' => 1]);
        $this->getJson("/api/jadwalHarian/{$harian}")->assertJsonPath('data.sisa_tempat', 0);
    }

    // ── Setting a session's status directly ──

    #[Group('FR-SCH-03')]
    public function test_mo_sets_libur_and_digantikan_on_a_session()
    {
        $harian = $this->sessionOn(Carbon::today()->addDays(2));
        $member = Member::factory()->create(['sisa_deposit_reguler' => 50000]);
        $this->book($member, $harian);
        $budi = Instruktur::factory()->create(['nama_instruktur' => 'Budi']);

        Sanctum::actingAs($this->mo());

        $this->putJson("/api/jadwalHarian/{$harian}", ['status' => 'Digantikan'])->assertStatus(422);
        $this->putJson("/api/jadwalHarian/{$harian}", [
            'status' => 'Digantikan', 'id_instruktur_pengganti' => $this->instruktur->id_instruktur,
        ])->assertStatus(400);

        $this->putJson("/api/jadwalHarian/{$harian}", [
            'status' => 'Digantikan', 'id_instruktur_pengganti' => $budi->id_instruktur,
        ])->assertOk()->assertJsonPath('data.status_jadwal', 2)->assertJsonPath('data.nama_instruktur', 'Budi');

        $this->putJson("/api/jadwalHarian/{$harian}", ['status' => 'Libur'])
            ->assertOk()->assertJsonPath('data.status_jadwal', 1)->assertJsonPath('data.label_status', 'Libur');
        $this->assertEquals(50000, (float) $member->fresh()->sisa_deposit_reguler);

        // The member still sees the booking, marked Libur (Q-8)
        Sanctum::actingAs($member);
        $this->getJson('/api/me/bookingKelas')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 3);
        Sanctum::actingAs($this->mo());

        // Libur is final: its bookings were refunded
        $this->putJson("/api/jadwalHarian/{$harian}", ['status' => 'Normal'])->assertStatus(409);
    }

    #[Group('FR-SCH-03')]
    public function test_substitute_cannot_teach_two_classes_at_once()
    {
        $date = Carbon::today()->addDays(2);
        $harian = $this->sessionOn($date);
        $budi = Instruktur::factory()->create();
        $otherUmum = DB::table('jadwal_umum')->insertGetId([
            'id_instruktur' => $budi->id_instruktur, 'id_kelas' => $this->kelas->id_kelas,
            'hari' => 'monday', 'jam' => '09:00:00',
        ], 'id_jadwal_umum');
        $this->sessionOn($date, $otherUmum);

        Sanctum::actingAs($this->mo());
        $this->putJson("/api/jadwalHarian/{$harian}", [
            'status' => 'Digantikan', 'id_instruktur_pengganti' => $budi->id_instruktur,
        ])->assertStatus(400);
    }

    // ── Class bookings ──

    #[Group('FR-BKG-04')]
    #[Group('NFR-DAT-01')]
    public function test_cancelled_class_booking_keeps_its_row_and_can_be_booked_again()
    {
        $harian = $this->sessionOn(Carbon::today()->addDays(2));
        $member = Member::factory()->create(['sisa_deposit_reguler' => 50000]);
        $booking = $this->book($member, $harian);

        $this->deleteJson("/api/bookingKelas/{$booking}")->assertOk();
        $this->assertDatabaseHas('booking_kelas', ['id_booking_kelas' => $booking, 'status' => 2, 'harga' => 50000]);
        $this->assertEquals(50000, (float) $member->fresh()->sisa_deposit_reguler);

        $this->deleteJson("/api/bookingKelas/{$booking}")->assertStatus(400);
        $this->book($member, $harian);
    }

    #[Group('FR-BKG-04')]
    public function test_package_is_refunded_to_the_package_that_paid()
    {
        $harian = $this->sessionOn(Carbon::today()->addDays(2));
        $member = Member::factory()->create();
        $first = $this->paket($member, 1, Carbon::today()->addDays(5));
        $second = $this->paket($member, 4, Carbon::today()->addDays(20));

        $booking = $this->book($member, $harian);
        $this->assertDatabaseHas('booking_kelas', ['id_booking_kelas' => $booking, 'id_deposit_paket' => $first]);

        $this->deleteJson("/api/bookingKelas/{$booking}")->assertOk();
        $this->assertSame(1, (int) DB::table('deposit_paket')->where('id_deposit_paket', $first)->value('jumlah_deposit_paket'));
        $this->assertSame(4, (int) DB::table('deposit_paket')->where('id_deposit_paket', $second)->value('jumlah_deposit_paket'));
    }

    #[Group('FR-BKG-03')]
    public function test_package_must_still_be_valid_on_the_session_date()
    {
        $harian = $this->sessionOn(Carbon::today()->addDays(10));
        $member = Member::factory()->create(['sisa_deposit_reguler' => 0]);
        $this->paket($member, 5, Carbon::today()->addDays(5));

        Sanctum::actingAs($member);
        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $harian])->assertStatus(400);
    }

    #[Group('FR-BKG-03')]
    public function test_session_that_already_started_cannot_be_booked()
    {
        $this->travelTo(Carbon::today()->setTime(10, 0));
        $harian = $this->sessionOn(Carbon::today()); // 09:00
        Sanctum::actingAs(Member::factory()->create(['sisa_deposit_reguler' => 100000]));

        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $harian])->assertStatus(400);
    }

    // ── Attendance ──

    #[Group('FR-ATT-02')]
    #[Group('NFR-SEC-03')]
    public function test_attendance_only_on_the_session_day_by_its_instructor()
    {
        $harian = $this->sessionOn(Carbon::today()->addDays(2));
        $booking = $this->book(Member::factory()->create(['sisa_deposit_reguler' => 50000]), $harian);

        Sanctum::actingAs(Instruktur::factory()->create());
        $this->putJson("/api/presensiKelas/{$booking}")->assertStatus(403);

        Sanctum::actingAs($this->instruktur);
        $this->putJson("/api/presensiKelas/{$booking}")->assertStatus(400);

        $this->travelTo(Carbon::today()->addDays(2)->setTime(9, 5));
        $this->putJson("/api/presensiKelas/{$booking}")->assertOk();
        $this->putJson("/api/presensiKelas/{$booking}")->assertStatus(409);
    }
}
