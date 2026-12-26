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
 * NFR-DAT-01/02 (history is kept, receipts store their values), FR-RPT and
 * the weekly schedule rules from the DPPL review.
 */
class HistoryAndReportsTest extends TestCase
{
    use RefreshDatabase;

    private function pegawai(int $role): Pegawai
    {
        return Pegawai::create([
            'nama_pegawai' => "P{$role}", 'username' => "p{$role}_" . uniqid(),
            'password' => Hash::make('password123'), 'id_role' => $role,
        ]);
    }

    /** @return array{0:int,1:int,2:Instruktur,3:Kelas} [id_jadwal_umum, id_jadwal_harian, instruktur, kelas] */
    private function slot(Carbon $date, string $jam = '09:00:00', ?Instruktur $instruktur = null): array
    {
        $instruktur ??= Instruktur::factory()->create();
        $kelas = Kelas::create(['nama_kelas' => 'Yoga', 'tarif' => 50000]);
        $umum = DB::table('jadwal_umum')->insertGetId([
            'id_instruktur' => $instruktur->id_instruktur, 'id_kelas' => $kelas->id_kelas,
            'hari' => strtolower($date->englishDayOfWeek), 'jam' => $jam,
        ], 'id_jadwal_umum');
        $harian = $this->insertSession([
            'id_jadwal_umum' => $umum, 'hari' => $date->toDateString(),
        ], 'id_jadwal_harian');

        return [$umum, $harian, $instruktur, $kelas];
    }

    // ── Deletes keep history ──

    #[Group('FR-ADM-04')]
    #[Group('NFR-DAT-01')]
    public function test_deleting_a_member_keeps_their_transactions()
    {
        Sanctum::actingAs($kasir = $this->pegawai(3));
        $member = Member::factory()->create(['username' => 'budi', 'password' => Hash::make('password123')]);
        $this->postJson('/api/aktivasi', ['id_member' => $member->id_member])->assertStatus(201);

        $this->deleteJson("/api/member/{$member->id_member}")->assertOk();

        $this->assertSoftDeleted('member', ['id_member' => $member->id_member]);
        $this->assertDatabaseHas('aktivasi', ['id_member' => $member->id_member]);
        $this->getJson('/api/laporanPendapatan/' . now()->year)->assertStatus(403); // kasir

        // A deactivated member cannot log in or be charged again
        $this->postJson('/api/login', ['username' => 'budi', 'password' => 'password123'])->assertStatus(401);
        $this->postJson('/api/aktivasi', ['id_member' => $member->id_member])->assertStatus(422);
    }

    #[Group('FR-ADM-04')]
    #[Group('NFR-DAT-01')]
    #[Group('FR-RPT-01')]
    public function test_deleting_a_kasir_keeps_the_revenue_they_took()
    {
        $kasir = $this->pegawai(3);
        Sanctum::actingAs($kasir);
        $this->postJson('/api/aktivasi', ['id_member' => Member::factory()->create()->id_member])->assertStatus(201);

        Sanctum::actingAs($this->pegawai(1));
        $this->deleteJson("/api/pegawai/{$kasir->id_pegawai}")->assertOk();

        Sanctum::actingAs($this->pegawai(2));
        $this->getJson('/api/laporanPendapatan/' . now()->year)
            ->assertJsonPath('meta.total_tahunan', 3000000);
    }

    #[Group('FR-RPT-01')]
    public function test_revenue_report_adds_each_source_up_per_month_of_the_year()
    {
        $kasir = $this->pegawai(3);
        $member = Member::factory()->create();
        $kelas = Kelas::create(['nama_kelas' => 'Yoga', 'tarif' => 50000]);
        $row = fn (string $no) => [
            'id_member' => $member->id_member, 'id_pegawai' => $kasir->id_pegawai, 'no_struk' => $no,
        ];

        DB::table('aktivasi')->insert([
            $row('A1') + ['tanggal_aktivasi' => '2025-01-01', 'harga' => 3000000],
            $row('A2') + ['tanggal_aktivasi' => '2025-01-31', 'harga' => 3000000],
            $row('A3') + ['tanggal_aktivasi' => '2024-12-31', 'harga' => 3000000],
        ]);
        DB::table('deposit_reguler')->insert([
            $row('R1') + ['tanggal' => '2025-01-15', 'deposit' => 500000, 'bonus' => 100000],
            $row('R2') + ['tanggal' => '2025-12-31', 'deposit' => 1000000, 'bonus' => 0],
        ]);
        DB::table('deposit_paket')->insert([
            $row('P1') + ['tanggal' => '2025-03-10', 'id_kelas' => $kelas->id_kelas, 'harga' => 250000, 'deposit' => 5],
            $row('P2') + ['tanggal' => '2025-03-10', 'id_kelas' => $kelas->id_kelas, 'harga' => 500000, 'deposit' => 10],
        ]);

        Sanctum::actingAs($this->pegawai(2));
        $data = $this->getJson('/api/laporanPendapatan/2025')
            ->assertOk()
            ->assertJsonPath('meta.total_tahunan', 8250000)
            ->json('data');

        $this->assertCount(12, $data);
        $this->assertEquals([6000000, 500000, 6500000], [$data[0]['total_aktivasi'], $data[0]['total_deposit'], $data[0]['total_bulanan']]);
        $this->assertEquals(0, $data[1]['total_bulanan']);
        $this->assertEquals(750000, $data[2]['total_deposit']);
        $this->assertEquals(1000000, $data[11]['total_bulanan']);

        $this->getJson('/api/dropdownPendapatan')->assertJsonPath('data.years', [['year' => 2024], ['year' => 2025]]);
    }

    #[Group('FR-ADM-04')]
    public function test_class_or_instructor_with_weekly_slots_cannot_be_deleted()
    {
        [$umum, , $instruktur, $kelas] = $this->slot(Carbon::today()->addDays(3));
        Sanctum::actingAs($this->pegawai(1));

        $this->deleteJson("/api/kelas/{$kelas->id_kelas}")->assertStatus(409);
        $this->deleteJson("/api/instruktur/{$instruktur->id_instruktur}")->assertStatus(409);

        DB::table('jadwal_umum')->where('id_jadwal_umum', $umum)->update(['deleted_at' => now()]);
        $this->deleteJson("/api/kelas/{$kelas->id_kelas}")->assertOk();
        $this->assertSoftDeleted('kelas', ['id_kelas' => $kelas->id_kelas]);
    }

    // ── Weekly schedule ──

    #[Group('FR-SCH-01')]
    #[Group('NFR-DAT-01')]
    public function test_removing_a_weekly_slot_with_paid_bookings_needs_libur_first()
    {
        [$umum, $harian] = $this->slot(Carbon::today()->addDays(3));
        $past = $this->insertSession([
            'id_jadwal_umum' => $umum, 'hari' => Carbon::today()->subDays(4)->toDateString(),
        ], 'id_jadwal_harian');
        $member = Member::factory()->create(['sisa_deposit_reguler' => 50000]);
        Sanctum::actingAs($member);
        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $harian])->assertStatus(201);

        Sanctum::actingAs($this->pegawai(2));
        $this->deleteJson("/api/jadwalUmum/{$umum}")->assertStatus(409);

        $this->putJson("/api/jadwalHarian/{$harian}", ['status' => 'Libur'])->assertOk();
        $this->deleteJson("/api/jadwalUmum/{$umum}")->assertOk();

        $this->assertEquals(50000, (float) $member->fresh()->sisa_deposit_reguler);
        $this->assertSoftDeleted('jadwal_umum', ['id_jadwal_umum' => $umum]);
        $this->assertDatabaseHas('jadwal_harian', ['id_jadwal_harian' => $past]);
        $this->assertDatabaseHas('booking_kelas', ['id_jadwal_harian' => $harian, 'status' => 3]);
        $this->getJson('/api/jadwalUmum')->assertJsonCount(0, 'data');

        // A removed slot is not generated again
        $this->postJson('/api/jadwalHarian')->assertJsonPath('data.dibuat', 0);
    }

    #[Group('FR-SCH-01')]
    public function test_weekly_slot_refuses_an_instructor_clash_and_accepts_seconds()
    {
        $instruktur = Instruktur::factory()->create();
        $kelas = Kelas::create(['nama_kelas' => 'Zumba', 'tarif' => 1]);
        $other = Instruktur::factory()->create();
        Sanctum::actingAs($this->pegawai(2));

        $body = ['hari' => 'monday', 'jam' => '09:00', 'id_kelas' => $kelas->id_kelas, 'id_instruktur' => $instruktur->id_instruktur];
        $id = $this->postJson('/api/jadwalUmum', $body)->assertStatus(201)->json('data.id_jadwal_umum');
        $this->postJson('/api/jadwalUmum', $body)->assertStatus(422)->assertJsonValidationErrors('jam');

        // The edit page sends back the H:i:s value it received
        $this->putJson("/api/jadwalUmum/{$id}", ['hari' => 'tuesday', 'jam' => '10:00:00', 'id_instruktur' => $other->id_instruktur])
            ->assertOk();
        $this->assertDatabaseHas('jadwal_umum', ['id_jadwal_umum' => $id, 'hari' => 'tuesday', 'id_instruktur' => $other->id_instruktur]);
    }

    // ── Reports ──

    #[Group('FR-RPT-03')]
    public function test_class_report_counts_attendance_and_only_approved_libur()
    {
        $date = Carbon::today()->startOfMonth()->addDays(2);
        [$umum, $a, $instruktur] = $this->slot($date);
        $b = $this->insertSession(['id_jadwal_umum' => $umum, 'hari' => $date->copy()->addDays(7)->toDateString(), 'status' => 1], 'id_jadwal_harian');
        $c = $this->insertSession(['id_jadwal_umum' => $umum, 'hari' => $date->copy()->addDays(14)->toDateString()], 'id_jadwal_harian');
        // Rejected leave on c does not make it libur
        DB::table('izin')->insert(['id_instruktur' => $instruktur->id_instruktur, 'id_jadwal_harian' => $c,
            'detail_izin' => 'x', 'tanggal_izin' => $date->toDateString(), 'konfirmasi' => 2]);
        foreach ([1, 1, 0, 2] as $i => $status) {
            DB::table('booking_kelas')->insert([
                'id_member' => Member::factory()->create()->id_member, 'id_jadwal_harian' => $a,
                'no_booking' => "b{$i}", 'jenis' => 'reguler', 'status' => $status,
            ]);
        }

        Sanctum::actingAs($this->pegawai(2));
        $this->getJson("/api/laporanAktivitasKelas/{$date->month}/{$date->year}")
            ->assertOk()
            ->assertJsonPath('data.0.total_peserta', 2)
            ->assertJsonPath('data.0.total_libur', 1)
            ->assertJsonPath('meta.bulan', $date->locale('id')->translatedFormat('F'));
    }

    #[Group('FR-RPT-04')]
    public function test_performance_report_sums_lateness_per_month_and_counts_approved_leave()
    {
        $this->travelTo(Carbon::create(2026, 11, 10, 10, 30));
        [, $nov, $instruktur] = $this->slot(Carbon::today(), '09:00:00');
        Sanctum::actingAs($this->pegawai(2));
        $this->postJson('/api/presensiInstruktur', ['id_jadwal_harian' => $nov, 'mulai_kelas' => '09:20', 'selesai_kelas' => '10:00'])
            ->assertStatus(201);
        DB::table('izin')->insert([
            ['id_instruktur' => $instruktur->id_instruktur, 'id_jadwal_harian' => $nov, 'detail_izin' => 'a', 'tanggal_izin' => '2026-11-20', 'konfirmasi' => 1],
            ['id_instruktur' => $instruktur->id_instruktur, 'id_jadwal_harian' => $nov, 'detail_izin' => 'b', 'tanggal_izin' => '2026-11-21', 'konfirmasi' => 2],
        ]);

        $this->travelTo(Carbon::create(2026, 12, 7, 10, 30));
        [, $dec] = $this->slot(Carbon::today(), '09:00:00', $instruktur);
        $this->postJson('/api/presensiInstruktur', ['id_jadwal_harian' => $dec, 'mulai_kelas' => '09:05', 'selesai_kelas' => '10:00'])
            ->assertStatus(201);

        $this->getJson('/api/laporanKinerjaInstruktur/11/2026')
            ->assertJsonPath('data.0.jumlah_hadir', 1)
            ->assertJsonPath('data.0.jumlah_libur', 1)
            ->assertJsonPath('data.0.waktu_terlambat', 20)
            ->assertJsonPath('meta.bulan', 'November');
        // December shows December's lateness, not a running total
        $this->getJson('/api/laporanKinerjaInstruktur/12/2026')
            ->assertJsonPath('data.0.waktu_terlambat', 5)
            ->assertJsonPath('meta.bulan', 'Desember');

        Sanctum::actingAs($instruktur);
        $this->getJson('/api/me/instruktur')->assertJsonPath('data.waktu_terlambat', 5);
        $this->getJson('/api/me/riwayat')->assertOk()->assertJsonCount(3, 'data');
    }

    #[Group('FR-ATT-04')]
    public function test_instructor_attendance_only_on_the_session_day()
    {
        [, $harian] = $this->slot(Carbon::today()->addDay());
        Sanctum::actingAs($this->pegawai(2));

        $this->postJson('/api/presensiInstruktur', ['id_jadwal_harian' => $harian, 'mulai_kelas' => '09:00', 'selesai_kelas' => '10:00'])
            ->assertStatus(400);
    }

    #[Group('FR-RPT-02')]
    public function test_gym_report_counts_check_ins_not_bookings()
    {
        $date = Carbon::today();
        foreach ([1, 0, 2] as $status) {
            DB::table('booking_gym')->insert([
                'id_member' => Member::factory()->create()->id_member, 'tanggal' => $date->toDateString(),
                'slot_waktu' => '09:00:00', 'status' => $status,
            ]);
        }

        Sanctum::actingAs($this->pegawai(2));
        $this->getJson("/api/laporanAktivitasGym/{$date->month}/{$date->year}")->assertJsonPath('meta.total', 1);
    }

    // ── Receipts ──

    #[Group('FR-ATT-03')]
    #[Group('NFR-DAT-02')]
    public function test_class_receipt_prints_the_values_stored_at_attendance()
    {
        $this->travelTo(Carbon::today()->setTime(8, 0));
        [, $harian, $instruktur] = $this->slot(Carbon::today());
        $member = Member::factory()->create(['sisa_deposit_reguler' => 80000]);
        Sanctum::actingAs($member);
        $booking = $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $harian])->json('data.id_booking_kelas');

        Sanctum::actingAs($instruktur);
        $this->putJson("/api/presensiKelas/{$booking}")->assertOk();

        // Later top-ups do not change the printed receipt
        $member->update(['sisa_deposit_reguler' => 999000]);

        Sanctum::actingAs($this->pegawai(3));
        $id = DB::table('presensi_kelas')->value('id_presensi_kelas');
        $struk = $this->getJson("/api/presensiKelas/{$id}/struk")->assertOk()->json('data');
        $this->assertEquals(30000, (float) $struk['sisa_deposit_reguler']);
        $this->assertEquals(50000, (float) $struk['tarif']);
    }

    #[Group('FR-ATT-01')]
    public function test_gym_check_in_only_on_the_booking_date_and_records_the_kasir()
    {
        $member = Member::factory()->create();
        $tomorrow = DB::table('booking_gym')->insertGetId([
            'id_member' => $member->id_member, 'tanggal' => Carbon::tomorrow()->toDateString(),
            'slot_waktu' => '09:00:00', 'status' => 0,
        ], 'id_booking_gym');
        $today = DB::table('booking_gym')->insertGetId([
            'id_member' => Member::factory()->create()->id_member, 'tanggal' => Carbon::today()->toDateString(),
            'slot_waktu' => '09:00:00', 'status' => 0,
        ], 'id_booking_gym');

        Sanctum::actingAs($kasir = $this->pegawai(3));
        $this->putJson("/api/presensiGym/{$tomorrow}")->assertStatus(400);
        $this->putJson("/api/presensiGym/{$today}")->assertOk();
        $this->assertDatabaseHas('presensi_gym', ['id_booking_gym' => $today, 'id_pegawai' => $kasir->id_pegawai]);
    }

    // ── Leftovers ──

    #[Group('NFR-SEC-01')]
    public function test_reset_instruktur_is_gone_and_the_root_answers_json()
    {
        Sanctum::actingAs($this->pegawai(3));
        $this->postJson('/api/resetInstruktur')->assertNotFound();

        $this->get('/')->assertOk()->assertJsonPath('status', 'ok');
    }
}
