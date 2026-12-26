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
 * Attendance the MO records: start and end with one tap, typed times, and
 * what was missed, up to two days later (BR-29).
 */
class PresensiSusulanTest extends TestCase
{
    use RefreshDatabase;

    private Pegawai $mo;

    private Instruktur $ani;

    private int $umum;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-14 07:00:00')); // a Monday
        $this->mo = Pegawai::create([
            'nama_pegawai' => 'Bu Rina', 'username' => 'rina',
            'password' => Hash::make('password123'), 'id_role' => 2,
        ]);
        $this->ani = Instruktur::factory()->create(['nama_instruktur' => 'Ani']);
        $this->umum = DB::table('jadwal_umum')->insertGetId([
            'id_instruktur' => $this->ani->id_instruktur,
            'id_kelas' => Kelas::create(['nama_kelas' => 'Yoga', 'tarif' => 50000])->id_kelas,
            'hari' => 'monday', 'jam' => '09:00:00',
        ], 'id_jadwal_umum');
        Sanctum::actingAs($this->mo);
    }

    private function sessionOn(string $hari): int
    {
        return $this->insertSession(['id_jadwal_umum' => $this->umum, 'hari' => $hari]);
    }

    private function book(int $sesi): int
    {
        Sanctum::actingAs(Member::factory()->create(['status' => 1, 'masa_aktif' => '2027-06-01', 'sisa_deposit_reguler' => 50000]));
        $id = $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $sesi])->assertStatus(201)->json('data.id_booking_kelas');
        Sanctum::actingAs($this->mo);

        return $id;
    }

    #[Group('FR-ATT-04')]
    public function test_the_mo_starts_and_ends_a_class_with_the_servers_clock()
    {
        $sesi = $this->sessionOn('2026-12-14');

        $this->postJson("/api/presensiInstruktur/{$sesi}/mulai")->assertStatus(400)
            ->assertJsonPath('message', 'Kelas baru bisa dimulai 30 menit sebelum jadwalnya.');
        $this->postJson("/api/presensiInstruktur/{$sesi}/selesai")->assertStatus(404);

        $this->travelTo(Carbon::parse('2026-12-14 09:07:30'));
        $this->postJson("/api/presensiInstruktur/{$sesi}/mulai")->assertStatus(201);
        $this->postJson("/api/presensiInstruktur/{$sesi}/mulai")->assertStatus(409);
        $this->getJson('/api/presensiInstruktur')
            ->assertJsonPath('data.0.terlambat_menit', 7)
            ->assertJsonPath('data.0.selesai_kelas', null)
            ->assertJsonPath('data.0.dicatat_oleh', 'Bu Rina');

        // The start can be corrected while the class is running
        $this->putJson("/api/presensiInstruktur/{$sesi}", ['mulai_kelas' => '09:02'])->assertOk();

        $this->travelTo(Carbon::parse('2026-12-14 10:01:00'));
        $this->postJson("/api/presensiInstruktur/{$sesi}/selesai")->assertOk();
        $this->postJson("/api/presensiInstruktur/{$sesi}/selesai")->assertStatus(409);
        $this->assertDatabaseHas('presensi_instruktur', [
            'id_jadwal_harian' => $sesi, 'id_instruktur' => $this->ani->id_instruktur,
            'mulai_kelas' => '2026-12-14 09:02:00', 'selesai_kelas' => '2026-12-14 10:01:00', 'terlambat_menit' => 2,
        ]);

        Sanctum::actingAs($this->ani);
        $this->postJson("/api/presensiInstruktur/{$sesi}/mulai")->assertStatus(403);
    }

    #[Group('FR-ATT-04')]
    public function test_once_a_class_should_be_over_its_times_are_typed()
    {
        $sesi = $this->sessionOn('2026-12-14');
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00'));

        $this->postJson("/api/presensiInstruktur/{$sesi}/mulai")->assertStatus(400)
            ->assertJsonPath('message', 'Kelas ini seharusnya sudah selesai. Ketik jam mulai dan selesainya.');
        $this->postJson('/api/presensiInstruktur', [
            'id_jadwal_harian' => $sesi, 'mulai_kelas' => '09:00', 'selesai_kelas' => '10:00',
        ])->assertStatus(201);
    }

    #[Group('FR-ATT-07')]
    public function test_missed_attendance_can_be_recorded_up_to_two_days_after_the_class()
    {
        $kemarin = $this->sessionOn('2026-12-14');
        $booking = $this->book($kemarin);
        $body = ['id_jadwal_harian' => $kemarin, 'mulai_kelas' => '09:05', 'selesai_kelas' => '10:00'];

        $this->putJson("/api/presensiKelas/{$booking}")->assertStatus(400)->assertJsonPath('message', 'Kelas ini belum dimulai.');

        $this->travelTo(Carbon::parse('2026-12-16 08:00:00'));
        $this->getJson('/api/presensiInstruktur?terlewat=1')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.hari', '2026-12-14')
            ->assertJsonPath('data.0.bisa_diisi', true)
            ->assertJsonPath('data.0.jumlah_peserta', 1)
            ->assertJsonPath('data.0.jumlah_hadir', 0);

        $this->postJson('/api/presensiInstruktur', $body)->assertStatus(201);
        // The times are in, but nobody is marked present yet
        $this->getJson('/api/presensiInstruktur?terlewat=1')->assertJsonCount(1, 'data');
        $this->putJson("/api/presensiKelas/{$booking}")->assertOk();
        $this->getJson('/api/presensiInstruktur?terlewat=1')->assertJsonCount(0, 'data');

        $this->getJson('/api/presensiInstruktur?tanggal=2026-12-14')
            ->assertJsonPath('data.0.terlambat_menit', 5)
            ->assertJsonPath('data.0.dicatat_oleh', 'Bu Rina')
            ->assertJsonPath('data.0.dicatat_pada', '2026-12-16 08:00:00')
            ->assertJsonPath('data.0.jumlah_hadir', 1);
        $this->getJson("/api/jadwalHarian/{$kemarin}/peserta")
            ->assertJsonPath('data.0.status', 1)
            ->assertJsonPath('data.0.dicatat_oleh', 'Bu Rina');

        // A late row can be corrected the day it was recorded, and then not any more
        $jam = ['mulai_kelas' => '09:00', 'selesai_kelas' => '10:00'];
        $this->putJson("/api/presensiInstruktur/{$kemarin}", $jam)->assertOk();
        $this->travelTo(Carbon::parse('2026-12-17 08:00:00'));
        $this->putJson("/api/presensiInstruktur/{$kemarin}", $jam)->assertStatus(400);
        $this->getJson('/api/presensiInstruktur?tanggal=2026-12-14')->assertJsonPath('data.0.bisa_diisi', false);
    }

    #[Group('FR-ATT-07')]
    public function test_after_two_days_it_is_closed_and_the_instructor_only_has_the_class_day()
    {
        $sesi = $this->sessionOn('2026-12-14');
        $booking = $this->book($sesi);

        $this->travelTo(Carbon::parse('2026-12-15 08:00:00'));
        Sanctum::actingAs($this->ani);
        $this->putJson("/api/presensiKelas/{$booking}")->assertStatus(400)
            ->assertJsonPath('message', 'Presensi hanya bisa dicatat pada hari kelas.');

        $this->travelTo(Carbon::parse('2026-12-17 08:00:00'));
        Sanctum::actingAs($this->mo);
        $tutup = 'Presensi hanya bisa dicatat sampai 2 hari setelah kelas.';
        $this->putJson("/api/presensiKelas/{$booking}")->assertStatus(400)->assertJsonPath('message', $tutup);
        $this->postJson('/api/presensiInstruktur', [
            'id_jadwal_harian' => $sesi, 'mulai_kelas' => '09:00', 'selesai_kelas' => '10:00',
        ])->assertStatus(400)->assertJsonPath('message', $tutup);
        $this->getJson('/api/presensiInstruktur?terlewat=1')->assertJsonCount(0, 'data');

        $this->postJson('/api/presensiInstruktur', [
            'id_jadwal_harian' => $this->sessionOn('2026-12-18'), 'mulai_kelas' => '09:00', 'selesai_kelas' => '10:00',
        ])->assertStatus(400)->assertJsonPath('message', 'Kelas ini belum berlangsung.');
    }

    #[Group('FR-ATT-07')]
    public function test_a_class_left_running_can_be_ended_the_next_day_by_typing_the_time()
    {
        $sesi = $this->sessionOn('2026-12-14');
        $this->travelTo(Carbon::parse('2026-12-14 09:00:00'));
        $this->postJson("/api/presensiInstruktur/{$sesi}/mulai")->assertStatus(201);

        $this->travelTo(Carbon::parse('2026-12-15 08:00:00'));
        $this->getJson('/api/presensiInstruktur?terlewat=1')->assertJsonCount(1, 'data')->assertJsonPath('data.0.bisa_diisi', true);
        $this->postJson("/api/presensiInstruktur/{$sesi}/selesai")->assertStatus(400);
        $this->putJson("/api/presensiInstruktur/{$sesi}", ['mulai_kelas' => '09:00'])->assertStatus(400);
        $this->putJson("/api/presensiInstruktur/{$sesi}", ['mulai_kelas' => '09:00', 'selesai_kelas' => '10:00'])->assertOk();
        $this->getJson('/api/presensiInstruktur?terlewat=1')->assertJsonCount(0, 'data');
    }
}
