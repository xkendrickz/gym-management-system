<?php

namespace Tests\Feature;

use App\Models\Instruktur;
use App\Models\Kelas;
use App\Models\Member;
use App\Models\Pegawai;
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
 * FR-MEM, FR-EXP, FR-DEP and FR-BKG rules from the DPPL review.
 */
class MembershipLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function kasir(): Pegawai
    {
        return Pegawai::create([
            'nama_pegawai' => 'Kasir',
            'username'     => 'kasir_' . uniqid(),
            'password'     => Hash::make('password'),
            'id_role'      => 3,
        ]);
    }

    private function kelasSession(string $date, int $tarif = 50000): array
    {
        $instruktur = Instruktur::factory()->create();
        $kelas = Kelas::create(['nama_kelas' => 'Yoga', 'tarif' => $tarif]);
        $umum = DB::table('jadwal_umum')->insertGetId([
            'id_instruktur' => $instruktur->id_instruktur,
            'id_kelas'      => $kelas->id_kelas,
            'hari'          => 'monday',
            'jam'           => '09:00:00',
        ], 'id_jadwal_umum');
        $harian = $this->insertSession([
            'id_jadwal_umum' => $umum,
            'hari'           => $date,
        ], 'id_jadwal_harian');

        return [$harian, $kelas->id_kelas];
    }

    // ── Aktivasi ──

    #[Group('FR-MEM-04')]
    public function test_first_activation_runs_a_year_from_today()
    {
        Sanctum::actingAs($this->kasir());
        $member = Member::factory()->create(['status' => 0, 'masa_aktif' => null]);

        $this->postJson('/api/aktivasi', ['id_member' => $member->id_member])
            ->assertStatus(201)
            ->assertJsonPath('data.masa_aktif', Carbon::today()->addYear()->toDateString());

        $member->refresh();
        $this->assertSame(1, $member->status->value);
        $this->assertSame(Carbon::today()->addYear()->toDateString(), Carbon::parse($member->masa_aktif)->toDateString());
    }

    #[Group('FR-MEM-04')]
    public function test_early_renewal_extends_from_the_current_end()
    {
        Sanctum::actingAs($this->kasir());
        $end = Carbon::today()->addMonths(2);
        $member = Member::factory()->create(['status' => 1, 'masa_aktif' => $end->toDateString()]);

        $this->postJson('/api/aktivasi', ['id_member' => $member->id_member])
            ->assertStatus(201)
            ->assertJsonPath('data.masa_aktif', $end->copy()->addYear()->toDateString());
    }

    #[Group('FR-MEM-04')]
    public function test_renewal_after_expiry_starts_today()
    {
        Sanctum::actingAs($this->kasir());
        $member = Member::factory()->create([
            'status' => 0, 'masa_aktif' => Carbon::today()->subMonth()->toDateString(),
        ]);

        $this->postJson('/api/aktivasi', ['id_member' => $member->id_member])
            ->assertJsonPath('data.masa_aktif', Carbon::today()->addYear()->toDateString());
        $this->assertSame(1, $member->fresh()->status->value);
    }

    // ── Expiry ──

    #[Group('FR-EXP-01')]
    public function test_expire_deactivates_only_members_whose_period_ended()
    {
        $ended   = Member::factory()->create(['status' => 1, 'masa_aktif' => Carbon::yesterday()->toDateString()]);
        $lastDay = Member::factory()->create(['status' => 1, 'masa_aktif' => Carbon::today()->toDateString()]);
        $renewed = Member::factory()->create(['status' => 1, 'masa_aktif' => Carbon::today()->addYear()->toDateString()]);
        // An old aktivasi row that ended must not deactivate a renewed member
        DB::table('aktivasi')->insert([
            'id_member' => $renewed->id_member, 'id_pegawai' => $this->kasir()->id_pegawai,
            'no_struk' => 'old', 'tanggal_aktivasi' => Carbon::today()->subYears(2)->toDateString(),
            'harga' => 3000000, 'masa_aktif' => Carbon::today()->subYear()->toDateString(),
        ]);

        Artisan::call('members:expire');

        $this->assertSame(0, $ended->fresh()->status->value);
        $this->assertSame(1, $lastDay->fresh()->status->value);
        $this->assertSame(1, $renewed->fresh()->status->value);
    }

    #[Group('FR-EXP-01')]
    public function test_reset_member_endpoint_runs_the_expiry()
    {
        Sanctum::actingAs($this->kasir());
        $ended = Member::factory()->create(['status' => 1, 'masa_aktif' => Carbon::yesterday()->toDateString()]);

        $this->getJson('/api/expiring')->assertOk()->assertJsonCount(1, 'data.member')
            ->assertJsonPath('data.member.0.sudah_berakhir', true);

        $this->postJson('/api/resetMember')
            ->assertOk()
            ->assertJsonPath('data.dinonaktifkan', 1);

        $this->assertSame(0, $ended->fresh()->status->value);
        $this->getJson('/api/expiring')->assertJsonPath('data.member.0.status', 0);
    }

    #[Group('FR-EXP-01')]
    public function test_expiry_is_scheduled_nightly()
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command, 'members:expire'));

        $this->assertCount(1, $events);
        $this->assertSame('5 0 * * *', $events->first()->expression);
    }

    // ── Booking needs a membership that covers the date ──

    #[Group('FR-BKG-01')]
    #[Group('FR-BKG-03')]
    public function test_member_whose_period_ended_cannot_book()
    {
        $member = Member::factory()->create(['status' => 1, 'masa_aktif' => Carbon::yesterday()->toDateString()]);
        Sanctum::actingAs($member);

        $this->postJson('/api/bookingGym', [
            'tanggal' => Carbon::tomorrow()->toDateString(), 'slot_waktu' => '09:00:00',
        ])->assertStatus(400);

        [$harian] = $this->kelasSession(Carbon::tomorrow()->toDateString());
        $member->update(['sisa_deposit_reguler' => 1000000]);
        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $harian])->assertStatus(400);
    }

    #[Group('FR-BKG-01')]
    public function test_booking_after_masa_aktif_is_refused()
    {
        $member = Member::factory()->create(['status' => 1, 'masa_aktif' => Carbon::tomorrow()->toDateString()]);
        Sanctum::actingAs($member);

        $this->postJson('/api/bookingGym', [
            'tanggal' => Carbon::tomorrow()->toDateString(), 'slot_waktu' => '09:00',
        ])->assertStatus(201);

        $this->postJson('/api/bookingGym', [
            'tanggal' => Carbon::today()->addDays(2)->toDateString(), 'slot_waktu' => '09:00',
        ])->assertStatus(400);
    }

    // ── Gym booking ──

    #[Group('FR-BKG-01')]
    #[Group('NFR-MNT-01')]
    public function test_gym_booking_accepts_only_configured_slots_and_future_dates()
    {
        Sanctum::actingAs(Member::factory()->create());
        $tomorrow = Carbon::tomorrow()->toDateString();

        $this->postJson('/api/bookingGym', ['tanggal' => $tomorrow, 'slot_waktu' => '08:00'])->assertStatus(400);
        $this->postJson('/api/bookingGym', ['tanggal' => $tomorrow, 'slot_waktu' => 'pagi'])->assertStatus(400);
        $this->postJson('/api/bookingGym', [
            'tanggal' => Carbon::yesterday()->toDateString(), 'slot_waktu' => '09:00',
        ])->assertStatus(400);

        $this->postJson('/api/bookingGym', ['tanggal' => $tomorrow, 'slot_waktu' => '09:00'])
            ->assertStatus(201)
            ->assertJsonPath('data.slot_waktu', '09:00:00');
    }

    #[Group('FR-BKG-02')]
    #[Group('NFR-DAT-01')]
    public function test_cancelled_gym_booking_keeps_its_row_and_frees_the_place()
    {
        $member = Member::factory()->create();
        Sanctum::actingAs($member);
        $tomorrow = Carbon::tomorrow()->toDateString();

        $this->postJson('/api/bookingGym', ['tanggal' => $tomorrow, 'slot_waktu' => '09:00'])->assertStatus(201);
        $this->deleteJson("/api/bookingGym/{$member->id_member}/{$tomorrow}")->assertOk();

        $this->assertDatabaseHas('booking_gym', ['id_member' => $member->id_member, 'status' => 2]);

        // The member can book that day again
        $this->postJson('/api/bookingGym', ['tanggal' => $tomorrow, 'slot_waktu' => '11:00'])->assertStatus(201);
        $this->getJson("/api/bookingGym/{$member->id_member}")->assertJsonCount(1, 'data');
    }

    #[Group('FR-BKG-01')]
    public function test_gym_capacity_ignores_cancelled_bookings()
    {
        $tomorrow = Carbon::tomorrow()->toDateString();
        foreach (Member::factory()->count(10)->create() as $i => $m) {
            DB::table('booking_gym')->insert([
                'id_member' => $m->id_member, 'tanggal' => $tomorrow, 'slot_waktu' => '09:00:00',
                'status' => $i === 0 ? 2 : 0,
            ]);
        }

        Sanctum::actingAs(Member::factory()->create());
        $this->postJson('/api/bookingGym', ['tanggal' => $tomorrow, 'slot_waktu' => '09:00'])->assertStatus(201);

        Sanctum::actingAs(Member::factory()->create());
        $this->postJson('/api/bookingGym', ['tanggal' => $tomorrow, 'slot_waktu' => '09:00'])->assertStatus(400);
    }

    // ── Class packages ──

    #[Group('FR-DEP-02')]
    public function test_new_package_is_allowed_once_the_old_one_expired_with_sessions_left()
    {
        Sanctum::actingAs($kasir = $this->kasir());
        $member = Member::factory()->create();
        $kelas = Kelas::create(['nama_kelas' => 'Zumba', 'tarif' => 100000]);

        $this->postJson('/api/depositKelas', [
            'id_member' => $member->id_member, 'id_kelas' => $kelas->id_kelas, 'deposit' => 5,
        ])->assertStatus(201);

        // A second one while the first is usable is refused
        $this->postJson('/api/depositKelas', [
            'id_member' => $member->id_member, 'id_kelas' => $kelas->id_kelas, 'deposit' => 5,
        ])->assertStatus(400);

        DB::table('deposit_paket')->update(['berlaku_sampai' => Carbon::yesterday()->toDateString()]);

        $this->postJson('/api/depositKelas', [
            'id_member' => $member->id_member, 'id_kelas' => $kelas->id_kelas, 'deposit' => 10,
        ])->assertStatus(201);

        $this->assertDatabaseHas('deposit_paket', [
            'id_member' => $member->id_member, 'jumlah_deposit_paket' => 13,
            'berlaku_sampai' => Carbon::today()->addMonthNoOverflow()->addDay()->toDateString(),
        ]);
    }

    #[Group('FR-MEM-05')]
    public function test_profile_lists_each_usable_package_by_class()
    {
        $member = Member::factory()->create(['masa_aktif' => '2027-06-30']);
        $yoga = Kelas::create(['nama_kelas' => 'Yoga', 'tarif' => 1]);
        $zumba = Kelas::create(['nama_kelas' => 'Zumba', 'tarif' => 1]);
        $kasir = $this->kasir();
        foreach ([[$yoga, 6, 5], [$zumba, 13, 5], [$zumba, 4, -1]] as $i => [$kelas, $sisa, $days]) {
            DB::table('deposit_paket')->insert([
                'id_member' => $member->id_member, 'id_pegawai' => $kasir->id_pegawai,
                'id_kelas' => $kelas->id_kelas, 'no_struk' => "p{$i}", 'harga' => 1,
                'tanggal' => Carbon::today()->toDateString(), 'deposit' => 5,
                'jumlah_deposit_paket' => $sisa,
                'berlaku_sampai' => Carbon::today()->addDays($days)->toDateString(),
            ]);
        }

        Sanctum::actingAs($member);
        $this->getJson("/api/profileMember/{$member->id_member}")
            ->assertOk()
            ->assertJsonCount(2, 'data.paket')
            ->assertJsonPath('data.sisa_deposit_paket', 19)
            ->assertJsonPath('data.masa_aktif', '2027-06-30');
    }

    // ── Regular top-up ──

    #[Group('FR-DEP-01')]
    public function test_top_up_bonus_follows_the_dppl_example()
    {
        Sanctum::actingAs($this->kasir());
        $member = Member::factory()->create(['sisa_deposit_reguler' => 600000]);

        $this->postJson('/api/depositReguler', ['id_member' => $member->id_member, 'deposit' => 6500000])
            ->assertStatus(201);

        $this->assertEquals(7700000, (float) $member->fresh()->sisa_deposit_reguler);
        $this->assertDatabaseHas('deposit_reguler', ['id_member' => $member->id_member, 'bonus' => 600000]);
    }
}
