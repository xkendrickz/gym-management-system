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
 * What the kasir's desk needs: the day's transactions, a member with their
 * packages, and receipts that can be printed again later.
 */
class TransaksiTest extends TestCase
{
    use RefreshDatabase;

    private Pegawai $kasir;

    private Kelas $yoga;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00')); // a Monday
        $this->kasir = $this->staff('Kasir Pagi', 3);
        $this->yoga = Kelas::create(['nama_kelas' => 'Yoga', 'tarif' => 100000]);
    }

    private function staff(string $nama, int $role): Pegawai
    {
        return Pegawai::create([
            'nama_pegawai' => $nama, 'username' => 'staf_' . uniqid(),
            'password' => Hash::make('password123'), 'id_role' => $role,
        ]);
    }

    private function sell(Member $member, string $path, array $body = []): int
    {
        return array_values($this->postJson("/api/{$path}", ['id_member' => $member->id_member] + $body)
            ->assertStatus(201)->json('data'))[0];
    }

    #[Group('FR-DEP-03')]
    public function test_the_kasir_sees_the_days_transactions_with_totals_per_kind()
    {
        $budi = Member::factory()->create(['nama_member' => 'Budi', 'sisa_deposit_reguler' => 500000]);
        $citra = Member::factory()->create(['nama_member' => 'Citra']);

        Sanctum::actingAs($this->kasir);
        $this->travelTo(Carbon::parse('2026-12-13 15:00:00'));
        $this->sell($budi, 'depositReguler', ['deposit' => 70000]); // the day before

        $this->travelTo(Carbon::parse('2026-12-14 09:00:00'));
        $aktivasi = $this->sell($budi, 'aktivasi');
        $this->travelTo(Carbon::parse('2026-12-14 09:30:00'));
        $this->sell($budi, 'depositReguler', ['deposit' => 3000000]); // with a 300,000 bonus
        $this->sell($budi, 'depositReguler', ['deposit' => 3000000]); // two equal rows both count

        Sanctum::actingAs($this->staff('Kasir Sore', 3));
        $this->travelTo(Carbon::parse('2026-12-14 16:05:00'));
        $paket = $this->sell($citra, 'depositKelas', ['id_kelas' => $this->yoga->id_kelas, 'deposit' => 5]);

        $all = $this->getJson('/api/transaksi')->assertOk()->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.jenis', 'depositKelas')
            ->assertJsonPath('data.0.id', $paket)
            ->assertJsonPath('data.0.jam', '16:05')
            ->assertJsonPath('data.0.nama_kelas', 'Yoga')
            ->assertJsonPath('data.0.nama_pegawai', 'Kasir Sore')
            ->assertJsonPath('data.3.jenis', 'aktivasi')
            ->assertJsonPath('data.3.id', $aktivasi)
            ->assertJsonPath('meta.total', 4);
        // Money received, so without the bonus
        $this->assertEquals([
            ['jenis' => 'aktivasi', 'jumlah' => 1, 'nominal' => 3000000],
            ['jenis' => 'depositReguler', 'jumlah' => 2, 'nominal' => 6000000],
            ['jenis' => 'depositKelas', 'jumlah' => 1, 'nominal' => 500000],
        ], $all->json('meta.ringkasan'));
        $this->assertEquals(9500000, $all->json('meta.nominal'));

        // Only this kasir's own, for counting a shift
        $own = $this->getJson('/api/transaksi?saya=1')->assertJsonCount(1, 'data');
        $this->assertEquals(500000, $own->json('meta.nominal'));

        // A search narrows the rows, not the day's totals
        $found = $this->getJson('/api/transaksi?search=citra')->assertJsonCount(1, 'data');
        $this->assertEquals(9500000, $found->json('meta.nominal'));

        $before = $this->getJson('/api/transaksi?tanggal=2026-12-13')->assertJsonCount(1, 'data');
        $this->assertEquals(70000, $before->json('meta.nominal'));
        $this->getJson('/api/transaksi?tanggal=kemarin')->assertStatus(422);

        // A deleted member's transactions still count
        $citra->delete();
        $this->getJson('/api/transaksi')->assertJsonCount(4, 'data');

        Sanctum::actingAs($this->staff('MO', 2));
        $this->getJson('/api/transaksi')->assertStatus(403);
    }

    #[Group('FR-DEP-03')]
    public function test_a_member_and_the_expiring_list_carry_what_the_kasir_needs_to_sell()
    {
        $budi = Member::factory()->create();
        Sanctum::actingAs($this->kasir);
        $paket = $this->sell($budi, 'depositKelas', ['id_kelas' => $this->yoga->id_kelas, 'deposit' => 5]);

        $this->getJson("/api/member/{$budi->id_member}")->assertOk()
            ->assertJsonPath('data.paket.0.nama_kelas', 'Yoga')
            ->assertJsonPath('data.paket.0.jumlah_deposit_paket', 6);
        $this->getJson('/api/member')->assertJsonMissingPath('data.0.paket');

        $this->travelTo(Carbon::parse('2027-01-12 10:00:00'));
        $this->getJson('/api/expiring')
            ->assertJsonPath('data.paket.0.id_deposit_paket', $paket)
            ->assertJsonPath('data.paket.0.id_member', $budi->id_member);

        // Expired packages can't be used, so they are left out
        $this->travelTo(Carbon::parse('2027-02-01 10:00:00'));
        $this->getJson("/api/member/{$budi->id_member}")->assertJsonCount(0, 'data.paket');
    }

    #[Group('FR-DEP-02')]
    public function test_a_reprinted_package_receipt_shows_the_sessions_sold()
    {
        $budi = Member::factory()->create(['status' => 1, 'masa_aktif' => '2027-06-01']);
        Sanctum::actingAs($this->kasir);
        $paket = $this->sell($budi, 'depositKelas', ['id_kelas' => $this->yoga->id_kelas, 'deposit' => 5]);

        $slot = DB::table('jadwal_umum')->insertGetId([
            'id_instruktur' => Instruktur::factory()->create()->id_instruktur,
            'id_kelas' => $this->yoga->id_kelas, 'hari' => 'wednesday', 'jam' => '09:00:00',
        ], 'id_jadwal_umum');
        Sanctum::actingAs($budi);
        $bookings = array_map(fn (string $hari) => $this->postJson('/api/bookingKelas', [
            'id_jadwal_harian' => $this->insertSession(['id_jadwal_umum' => $slot, 'hari' => $hari]),
        ])->assertStatus(201)->json('data.id_booking_kelas'), ['2026-12-16', '2026-12-17']);
        $this->deleteJson("/api/bookingKelas/{$bookings[1]}")->assertOk(); // its session goes back

        $this->assertDatabaseHas('deposit_paket', ['id_deposit_paket' => $paket, 'jumlah_deposit_paket' => 5]);
        Sanctum::actingAs($this->kasir);
        $this->getJson("/api/depositKelas/{$paket}")->assertJsonPath('data.jumlah_deposit_paket', 6);
    }
}
