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
 * Bookings the kasir makes for a member at the desk (BR-30), and cancelling
 * a class shortly after booking it (BR-14).
 */
class BookingKasirTest extends TestCase
{
    use RefreshDatabase;

    private Pegawai $kasir;

    private Member $budi;

    private int $umum;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-14 08:00:00')); // a Monday
        $this->kasir = Pegawai::create([
            'nama_pegawai' => 'Dewi', 'username' => 'dewi',
            'password' => Hash::make('password123'), 'id_role' => 3,
        ]);
        $this->budi = $this->member();
        $this->umum = DB::table('jadwal_umum')->insertGetId([
            'id_instruktur' => Instruktur::factory()->create()->id_instruktur,
            'id_kelas' => Kelas::create(['nama_kelas' => 'Yoga', 'tarif' => 50000])->id_kelas,
            'hari' => 'monday', 'jam' => '09:00:00',
        ], 'id_jadwal_umum');
    }

    private function member(): Member
    {
        return Member::factory()->create(['status' => 1, 'masa_aktif' => '2027-06-01', 'sisa_deposit_reguler' => 100000]);
    }

    private function sessionOn(string $hari): int
    {
        return $this->insertSession(['id_jadwal_umum' => $this->umum, 'hari' => $hari]);
    }

    #[Group('FR-BKG-05')]
    public function test_the_kasir_books_a_class_for_a_member_and_cancels_it()
    {
        $sesi = $this->sessionOn('2026-12-16');
        Sanctum::actingAs($this->kasir);
        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $sesi])
            ->assertStatus(422)->assertJsonValidationErrors('id_member');

        $id = $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $sesi, 'id_member' => $this->budi->id_member])
            ->assertStatus(201)->assertJsonPath('data.oleh_kasir', true)->json('data.id_booking_kelas');
        $this->assertDatabaseHas('booking_kelas', [
            'id_booking_kelas' => $id, 'id_member' => $this->budi->id_member, 'id_pegawai' => $this->kasir->id_pegawai,
        ]);
        $this->assertEquals(50000, $this->budi->fresh()->sisa_deposit_reguler);

        // The member sees it as their own
        Sanctum::actingAs($this->budi);
        $this->getJson('/api/me/bookingKelas')->assertJsonPath('data.0.id_booking_kelas', $id)->assertJsonPath('data.0.oleh_kasir', true);

        Sanctum::actingAs($this->kasir);
        $this->getJson("/api/member/{$this->budi->id_member}/booking")->assertOk()
            ->assertJsonPath('data.kelas.0.nama_kelas', 'Yoga')
            ->assertJsonCount(0, 'data.gym');
        $this->deleteJson("/api/bookingKelas/{$id}")->assertOk();
        $this->assertEquals(100000, $this->budi->fresh()->sisa_deposit_reguler);
    }

    #[Group('FR-BKG-05')]
    public function test_the_kasir_books_a_running_gym_slot_for_a_walk_in()
    {
        $body = ['tanggal' => '2026-12-14', 'slot_waktu' => '07:00', 'id_member' => $this->budi->id_member];

        // Closed for the member, still open at the desk until the slot ends
        Sanctum::actingAs($this->budi);
        $this->getJson('/api/bookingGym/slots')->assertJsonPath('data.0.tersedia', false);
        $this->postJson('/api/bookingGym', $body)->assertStatus(400)->assertJsonPath('message', 'Slot waktu ini sudah dimulai.');

        Sanctum::actingAs($this->kasir);
        $this->getJson('/api/bookingGym/slots')->assertJsonPath('data.0.tersedia', true);
        $id = $this->postJson('/api/bookingGym', $body)->assertStatus(201)
            ->assertJsonPath('data.oleh_kasir', true)->json('data.id_booking_gym');
        $this->putJson("/api/presensiGym/{$id}")->assertOk();
        $this->getJson("/api/member/{$this->budi->id_member}/booking")->assertJsonPath('data.gym.0.status', 1);

        $this->travelTo(Carbon::parse('2026-12-14 09:00:00'));
        $this->postJson('/api/bookingGym', ['id_member' => $this->member()->id_member] + $body)
            ->assertStatus(400)->assertJsonPath('message', 'Slot waktu ini sudah selesai.');
    }

    #[Group('FR-BKG-05')]
    #[Group('NFR-SEC-03')]
    public function test_a_member_cannot_book_or_cancel_for_someone_else()
    {
        $sesi = $this->sessionOn('2026-12-16');
        $citra = $this->member();

        // The member's own id always comes from the token
        Sanctum::actingAs($citra);
        $id = $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $sesi, 'id_member' => $this->budi->id_member])
            ->assertStatus(201)->assertJsonPath('data.oleh_kasir', false)->json('data.id_booking_kelas');
        $this->assertDatabaseHas('booking_kelas', ['id_booking_kelas' => $id, 'id_member' => $citra->id_member, 'id_pegawai' => null]);
        $this->getJson("/api/member/{$this->budi->id_member}/booking")->assertStatus(403);

        Sanctum::actingAs($this->budi);
        $this->deleteJson("/api/bookingKelas/{$id}")->assertStatus(403);
    }

    #[Group('FR-BKG-04')]
    public function test_a_class_today_can_be_cancelled_within_ten_minutes_of_booking_it()
    {
        $sesi = $this->sessionOn('2026-12-14');
        Sanctum::actingAs($this->budi);
        $id = $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $sesi])->assertStatus(201)
            ->assertJsonPath('data.batas_batal', '2026-12-14 08:10:00')->json('data.id_booking_kelas');
        $this->travelTo(Carbon::parse('2026-12-14 08:09:59'));
        $this->deleteJson("/api/bookingKelas/{$id}")->assertOk();
        $this->assertEquals(100000, $this->budi->fresh()->sisa_deposit_reguler);

        $id = $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $sesi])->assertStatus(201)->json('data.id_booking_kelas');
        $this->travelTo(Carbon::parse('2026-12-14 08:20:00'));
        $this->deleteJson("/api/bookingKelas/{$id}")->assertStatus(400)
            ->assertJsonPath('message', 'Booking hanya bisa dibatalkan paling lambat H-1, atau dalam 10 menit setelah booking.');
    }

    #[Group('FR-BKG-04')]
    public function test_the_ten_minutes_end_when_the_class_starts_and_never_shorten_h_1()
    {
        $this->travelTo(Carbon::parse('2026-12-14 08:55:00'));
        Sanctum::actingAs($this->budi);
        $id = $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $this->sessionOn('2026-12-14')])
            ->assertStatus(201)->assertJsonPath('data.batas_batal', '2026-12-14 09:00:00')->json('data.id_booking_kelas');
        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $this->sessionOn('2026-12-16')])
            ->assertStatus(201)->assertJsonPath('data.batas_batal', '2026-12-16 00:00:00');

        $this->travelTo(Carbon::parse('2026-12-14 09:00:00'));
        $this->deleteJson("/api/bookingKelas/{$id}")->assertStatus(400);
    }
}
