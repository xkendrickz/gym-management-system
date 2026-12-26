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
 * Voiding a mistaken transaction: the kasir asks, the MO decides (BR-28).
 */
class PembatalanTest extends TestCase
{
    use RefreshDatabase;

    private Pegawai $kasir;

    private Pegawai $mo;

    private Kelas $yoga;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00')); // a Monday
        $this->kasir = $this->staff('Kasir Pagi', 3);
        $this->mo = $this->staff('Bu Rina', 2);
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
        Sanctum::actingAs($this->kasir);

        return array_values($this->postJson("/api/{$path}", ['id_member' => $member->id_member] + $body)
            ->assertStatus(201)->json('data'))[0];
    }

    private function ask(string $jenis, int $id, string $alasan = 'Salah ketik jumlah'): int
    {
        Sanctum::actingAs($this->kasir);

        return $this->postJson('/api/pembatalan', ['jenis' => $jenis, 'id_transaksi' => $id, 'alasan' => $alasan])
            ->assertStatus(201)->json('data.id_pembatalan');
    }

    private function decide(int $id, int $status)
    {
        Sanctum::actingAs($this->mo);

        return $this->putJson("/api/pembatalan/{$id}", ['status' => $status]);
    }

    private function sessionOn(string $hari): int
    {
        $slot = DB::table('jadwal_umum')->insertGetId([
            'id_instruktur' => Instruktur::factory()->create()->id_instruktur,
            'id_kelas' => $this->yoga->id_kelas, 'hari' => 'wednesday', 'jam' => '09:00:00',
        ], 'id_jadwal_umum');

        return $this->insertSession(['id_jadwal_umum' => $slot, 'hari' => $hari]);
    }

    #[Group('FR-DEP-04')]
    #[Group('FR-DEP-05')]
    public function test_a_mistyped_top_up_is_undone_with_its_bonus_once_the_mo_approves()
    {
        $budi = Member::factory()->create(['nama_member' => 'Budi', 'sisa_deposit_reguler' => 1000000]);
        $id = $this->sell($budi, 'depositReguler', ['deposit' => 10000000]); // with a 900,000 bonus
        $pembatalan = $this->ask('depositReguler', $id);

        // Nothing changes yet
        $this->assertEquals(11900000, $budi->fresh()->sisa_deposit_reguler);
        $this->getJson('/api/transaksi')
            ->assertJsonPath('data.0.status_pembatalan', 0)
            ->assertJsonPath('data.0.alasan_pembatalan', 'Salah ketik jumlah')
            ->assertJsonPath('meta.nominal', 10000000);

        Sanctum::actingAs($this->mo);
        $this->getJson('/api/pembatalan?status=0')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.jenis', 'depositReguler')
            ->assertJsonPath('data.0.nama_member', 'Budi')
            ->assertJsonPath('data.0.tanggal', '2026-12-14')
            ->assertJsonPath('data.0.nominal', 10000000)
            ->assertJsonPath('data.0.bonus', 900000)
            ->assertJsonPath('data.0.sisa_deposit_reguler', 11900000)
            ->assertJsonPath('data.0.diajukan_oleh', 'Kasir Pagi');

        $this->decide($pembatalan, 1)->assertOk()
            ->assertJsonPath('data.status', 1)
            ->assertJsonPath('data.diputuskan_oleh', 'Bu Rina');
        $this->assertEquals(1000000, $budi->fresh()->sisa_deposit_reguler);
        $this->getJson('/api/pembatalan?status=0')->assertJsonCount(0, 'data');

        // A decision is final
        $this->decide($pembatalan, 2)->assertStatus(409);

        // It leaves the revenue and the day's total, but not the list
        $this->getJson('/api/laporanPendapatan/2026')->assertJsonPath('meta.total_tahunan', 0);
        $this->getJson('/api/dropdownPendapatan')->assertJsonPath('data.years', []);
        Sanctum::actingAs($this->kasir);
        $this->getJson('/api/transaksi')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status_pembatalan', 1)
            ->assertJsonPath('meta.nominal', 0);
        $this->getJson("/api/depositReguler/{$id}")
            ->assertJsonPath('data.deposit', 10000000)
            ->assertJsonPath('data.dibatalkan_pada', '2026-12-14 10:00:00');
        $this->postJson('/api/pembatalan', ['jenis' => 'depositReguler', 'id_transaksi' => $id, 'alasan' => 'Lagi'])
            ->assertStatus(409)->assertJsonPath('message', 'Transaksi ini sudah dibatalkan.');

        Sanctum::actingAs($budi->fresh());
        $this->getJson('/api/me/transaksi')->assertJsonPath('data.0.dibatalkan', true);
    }

    #[Group('FR-DEP-05')]
    public function test_a_top_up_the_member_already_spent_is_not_undone()
    {
        $budi = Member::factory()->create(['sisa_deposit_reguler' => 0]);
        $pembatalan = $this->ask('depositReguler', $this->sell($budi, 'depositReguler', ['deposit' => 200000]));
        $budi->fresh()->decrement('sisa_deposit_reguler', 100000);

        $this->decide($pembatalan, 1)->assertStatus(409);
        $this->assertEquals(100000, $budi->fresh()->sisa_deposit_reguler);
        $this->assertDatabaseHas('pembatalan', ['id_pembatalan' => $pembatalan, 'status' => 0]);

        // The right amount first, and then it can be
        $this->sell($budi, 'depositReguler', ['deposit' => 150000]);
        $this->decide($pembatalan, 1)->assertOk();
        $this->assertEquals(50000, $budi->fresh()->sisa_deposit_reguler);
    }

    #[Group('FR-DEP-04')]
    public function test_one_request_at_a_time_and_a_rejected_one_can_be_asked_again()
    {
        $budi = Member::factory()->create(['sisa_deposit_reguler' => 0]);
        $id = $this->sell($budi, 'depositReguler', ['deposit' => 200000]);
        $pertama = $this->ask('depositReguler', $id);
        $body = ['jenis' => 'depositReguler', 'id_transaksi' => $id, 'alasan' => 'Salah member'];
        $this->postJson('/api/pembatalan', $body)->assertStatus(409);

        $this->decide($pertama, 2)->assertOk()->assertJsonPath('message', 'Pembatalan ditolak.');
        $this->assertEquals(200000, $budi->fresh()->sisa_deposit_reguler);

        $this->ask('depositReguler', $id, 'Salah member');
        $this->getJson('/api/transaksi')->assertJsonPath('data.0.alasan_pembatalan', 'Salah member');

        $this->postJson('/api/pembatalan', ['alasan' => ' '] + $body)->assertStatus(422)->assertJsonValidationErrors('alasan');
        $this->postJson('/api/pembatalan', ['jenis' => 'gym'] + $body)->assertStatus(422)->assertJsonValidationErrors('jenis');
        $this->postJson('/api/pembatalan', ['id_transaksi' => 999] + $body)->assertStatus(404);

        // Each role its own part
        $this->getJson('/api/pembatalan')->assertStatus(403);
        $this->putJson("/api/pembatalan/{$pertama}", ['status' => 1])->assertStatus(403);
        Sanctum::actingAs($this->mo);
        $this->postJson('/api/pembatalan', $body)->assertStatus(403);
        Sanctum::actingAs($budi);
        $this->postJson('/api/pembatalan', $body)->assertStatus(403);
    }

    #[Group('FR-DEP-05')]
    public function test_a_voided_package_can_no_longer_be_used_and_a_used_one_stays()
    {
        $budi = Member::factory()->create(['status' => 1, 'masa_aktif' => '2027-06-01', 'sisa_deposit_reguler' => 0]);
        $paket = $this->sell($budi, 'depositKelas', ['id_kelas' => $this->yoga->id_kelas, 'deposit' => 5]);
        $pembatalan = $this->ask('depositKelas', $paket, 'Salah kelas');

        Sanctum::actingAs($budi);
        $booking = $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $this->sessionOn('2026-12-16')])
            ->assertStatus(201)->json('data.id_booking_kelas');
        $this->decide($pembatalan, 1)->assertStatus(409)
            ->assertJsonPath('message', 'Paket ini sudah dipakai untuk booking kelas, jadi tidak bisa dibatalkan.');

        Sanctum::actingAs($budi);
        $this->deleteJson("/api/bookingKelas/{$booking}")->assertOk();
        $this->decide($pembatalan, 1)->assertOk()->assertJsonPath('data.nama_kelas', 'Yoga');

        Sanctum::actingAs($budi);
        $this->getJson('/api/me/member')->assertJsonCount(0, 'data.paket');
        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $this->sessionOn('2026-12-17')])
            ->assertStatus(400)->assertJsonPath('message', 'Deposit tidak mencukupi untuk kelas ini.');

        // The receipt still says what was sold, and the right package can be bought
        $this->sell($budi, 'depositKelas', ['id_kelas' => $this->yoga->id_kelas, 'deposit' => 10]);
        $this->getJson("/api/depositKelas/{$paket}")->assertJsonPath('data.jumlah_deposit_paket', 6);
        $this->travelTo(Carbon::parse('2027-01-14 10:00:00'));
        $this->getJson('/api/expiring')->assertJsonCount(1, 'data.paket')
            ->assertJsonPath('data.paket.0.jumlah_deposit_paket', 13);
    }

    #[Group('FR-DEP-05')]
    public function test_voiding_an_activation_goes_back_to_the_masa_aktif_before_it()
    {
        $budi = Member::factory()->create(['status' => 0, 'masa_aktif' => null, 'sisa_deposit_reguler' => 100000]);
        $pertama = $this->sell($budi, 'aktivasi');
        $kedua = $this->sell($budi, 'aktivasi');
        $this->assertSame('2028-12-14', $budi->fresh()->masa_aktif->toDateString());

        // The newer one extends the older one
        $batalPertama = $this->ask('aktivasi', $pertama, 'Salah member');
        $this->decide($batalPertama, 1)->assertStatus(409);

        $this->decide($this->ask('aktivasi', $kedua, 'Tertekan dua kali'), 1)->assertOk();
        $this->assertSame('2027-12-14', $budi->fresh()->masa_aktif->toDateString());

        // Without any activation left, bookings ahead are cancelled and refunded
        Sanctum::actingAs($budi->fresh());
        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $this->sessionOn('2026-12-16')])->assertStatus(201);
        $this->postJson('/api/bookingGym', ['tanggal' => '2026-12-15', 'slot_waktu' => '07:00'])->assertStatus(201);
        $this->decide($batalPertama, 1)->assertOk();

        $budi->refresh();
        $this->assertNull($budi->masa_aktif);
        $this->assertSame(0, $budi->status->value);
        $this->assertEquals(100000, $budi->sisa_deposit_reguler);
        $this->assertDatabaseHas('booking_kelas', ['id_member' => $budi->id_member, 'status' => 2]);
        $this->assertDatabaseHas('booking_gym', ['id_member' => $budi->id_member, 'status' => 2]);
    }
}
