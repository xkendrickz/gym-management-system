<?php

namespace Tests\Feature;

use App\Models\Instruktur;
use App\Models\JadwalHarian;
use App\Models\JadwalUmum;
use App\Models\Kelas;
use App\Models\Member;
use App\Models\Pegawai;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Notices inside the app when the MO changes something (FR-NOT-01, BR-31).
 */
class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private Pegawai $mo;

    private Pegawai $kasir;

    private Instruktur $sari;

    private Instruktur $andi;

    private Member $budi;

    private JadwalHarian $yoga;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00')); // a Monday
        $this->mo = $this->staff(2);
        $this->kasir = $this->staff(3);
        $this->sari = $this->instruktur('Sari');
        $this->andi = $this->instruktur('Andi');
        $this->budi = $this->member('Budi');

        $kelas = Kelas::create(['nama_kelas' => 'Yoga', 'tarif' => 100000]);
        $slot = JadwalUmum::create([
            'id_kelas' => $kelas->id_kelas, 'id_instruktur' => $this->sari->id_instruktur, 'hari' => 'wednesday', 'jam' => '17:00:00',
        ]);
        $this->yoga = JadwalHarian::create([
            'id_jadwal_umum' => $slot->id_jadwal_umum, 'id_kelas' => $kelas->id_kelas,
            'id_instruktur' => $this->sari->id_instruktur, 'hari' => '2026-12-16', 'jam' => '17:00:00', 'status' => 0,
        ]);
        Sanctum::actingAs($this->budi);
        $this->postJson('/api/bookingKelas', ['id_jadwal_harian' => $this->yoga->id_jadwal_harian])->assertStatus(201);
    }

    private function staff(int $role): Pegawai
    {
        return Pegawai::create([
            'nama_pegawai' => 'Staf', 'username' => 'staf_' . uniqid(), 'password' => Hash::make('password123'), 'id_role' => $role,
        ]);
    }

    private function instruktur(string $nama): Instruktur
    {
        return Instruktur::create([
            'nama_instruktur' => $nama, 'tanggal_lahir' => '1990-01-01', 'username' => 'ins_' . uniqid(), 'password' => Hash::make('password123'),
        ]);
    }

    private function member(string $nama): Member
    {
        return Member::create([
            'member_id' => uniqid(), 'nama_member' => $nama, 'alamat' => 'x', 'tanggal_lahir' => '1998-01-01', 'telepon' => '0812',
            'email' => uniqid() . '@example.com', 'username' => 'mem_' . uniqid(), 'password' => Hash::make('password123'),
            'status' => 1, 'masa_aktif' => '2027-12-14', 'sisa_deposit_reguler' => 500000,
        ]);
    }

    private function change(string $status, ?Instruktur $pengganti = null): void
    {
        Sanctum::actingAs($this->mo);
        $this->putJson("/api/jadwalHarian/{$this->yoga->id_jadwal_harian}", [
            'status' => $status, 'id_instruktur_pengganti' => $pengganti?->id_instruktur,
        ])->assertStatus(200);
    }

    private function askLeave(): int
    {
        Sanctum::actingAs($this->sari);

        return $this->postJson('/api/izin', ['id_jadwal_harian' => $this->yoga->id_jadwal_harian, 'detail_izin' => 'Sakit'])
            ->assertStatus(201)->json('data.id_izin');
    }

    /**
     * What an account reads, as "title: text", and forget it.
     *
     * @return list<string>
     */
    private function read(Member|Instruktur $account): array
    {
        Sanctum::actingAs($account);
        $rows = $this->getJson('/api/me/notifikasi')->assertStatus(200)->json('data');
        $account->notifications()->delete();

        return array_map(fn (array $n) => "{$n['judul']}: {$n['isi']}", $rows);
    }

    public function test_fr_not_01_a_libur_class_tells_its_members_and_its_teacher(): void
    {
        $other = $this->member('Rina');
        $this->change('Libur');

        $this->assertSame(
            ['Kelas diliburkan: Yoga Rabu, 16 Des pukul 17:00 diliburkan. Rp 100.000 kembali ke deposit reguler Anda.'],
            $this->read($this->budi),
        );
        $this->assertSame(
            ['Kelas diliburkan: Yoga Rabu, 16 Des pukul 17:00 diliburkan. Anda tidak perlu mengajar.'],
            $this->read($this->sari),
        );
        $this->assertSame([], $this->read($other));
        $this->assertSame([], $this->read($this->andi));
    }

    public function test_fr_not_01_a_substitute_and_going_back_tell_everyone_concerned(): void
    {
        $this->change('Digantikan', $this->andi);
        $this->assertSame(
            ['Instruktur diganti: Yoga Rabu, 16 Des pukul 17:00 diajar Andi, bukan Sari. Booking Anda tetap berlaku.'],
            $this->read($this->budi),
        );
        $this->assertSame(['Anda menjadi pengganti: Anda menggantikan Sari di Yoga Rabu, 16 Des pukul 17:00.'], $this->read($this->andi));
        $this->assertSame(['Anda tidak jadi mengajar: Yoga Rabu, 16 Des pukul 17:00 diajar Andi.'], $this->read($this->sari));

        // Saving the same substitute again changes nothing
        $this->change('Digantikan', $this->andi);
        $this->assertSame([], $this->read($this->budi));

        $this->change('Normal');
        $this->assertStringContainsString('diajar Sari, bukan Andi', $this->read($this->budi)[0]);
        $this->assertSame(['Anda kembali mengajar: Anda mengajar Yoga Rabu, 16 Des pukul 17:00 seperti jadwal semula.'], $this->read($this->sari));
        $this->assertSame(['Anda tidak jadi mengajar: Yoga Rabu, 16 Des pukul 17:00 diajar Sari.'], $this->read($this->andi));
    }

    public function test_fr_not_01_a_second_substitute_replaces_the_scheduled_instructor(): void
    {
        $tono = $this->instruktur('Tono');
        $this->change('Digantikan', $this->andi);
        $this->read($this->andi);
        $this->read($this->sari);
        $this->change('Digantikan', $tono);

        $this->assertSame(['Anda tidak jadi mengajar: Yoga Rabu, 16 Des pukul 17:00 diajar Tono.'], $this->read($this->andi));
        $this->assertSame(['Anda menjadi pengganti: Anda menggantikan Sari di Yoga Rabu, 16 Des pukul 17:00.'], $this->read($tono));
        $this->assertSame([], $this->read($this->sari));
    }

    public function test_fr_not_01_an_instructor_hears_the_decision_on_their_leave_once(): void
    {
        $id = $this->askLeave();
        Sanctum::actingAs($this->mo);
        $this->putJson("/api/izin/{$id}", ['konfirmasi' => 2])->assertStatus(200);
        $this->assertSame(['Izin ditolak: Izin Anda untuk Yoga Rabu, 16 Des pukul 17:00 ditolak. Anda tetap mengajar.'], $this->read($this->sari));
        $this->assertSame([], $this->read($this->budi));

        $id = $this->askLeave();
        Sanctum::actingAs($this->mo);
        $this->putJson("/api/izin/{$id}", ['id_instruktur_pengganti' => $this->andi->id_instruktur])->assertStatus(200);
        $this->assertSame(['Izin disetujui: Izin Anda untuk Yoga Rabu, 16 Des pukul 17:00 disetujui. Andi menggantikan Anda.'], $this->read($this->sari));
        $this->assertCount(1, $this->read($this->budi));
        $this->assertCount(1, $this->read($this->andi));
    }

    public function test_fr_not_01_leave_without_a_substitute_cancels_the_class(): void
    {
        $id = $this->askLeave();
        Sanctum::actingAs($this->mo);
        $this->putJson("/api/izin/{$id}", ['konfirmasi' => 1])->assertStatus(200);

        $this->assertSame(['Izin disetujui: Izin Anda untuk Yoga Rabu, 16 Des pukul 17:00 disetujui. Kelasnya diliburkan.'], $this->read($this->sari));
        $this->assertCount(1, $this->read($this->budi));
    }

    public function test_fr_not_01_a_member_hears_that_a_transaction_was_voided(): void
    {
        $void = function (string $jenis, array $body = []) {
            Sanctum::actingAs($this->kasir);
            $id = array_values($this->postJson("/api/{$jenis}", ['id_member' => $this->budi->id_member] + $body)->assertStatus(201)->json('data'))[0];
            $id = $this->postJson('/api/pembatalan', ['jenis' => $jenis, 'id_transaksi' => $id, 'alasan' => 'Salah'])->assertStatus(201)->json('data.id_pembatalan');
            Sanctum::actingAs($this->mo);
            $this->putJson("/api/pembatalan/{$id}", ['status' => 1])->assertStatus(200);

            return $this->read($this->budi)[0];
        };

        $this->assertMatchesRegularExpression(
            '/^Transaksi dibatalkan: Deposit reguler Rp 500\.000 \(struk [\d.]+\) dibatalkan\. Deposit Anda sekarang Rp 400\.000\.$/',
            $void('depositReguler', ['deposit' => 500000]),
        );
        $this->assertStringContainsString('dibatalkan.', $void('aktivasi'));
    }

    public function test_fr_not_01_notices_are_counted_until_read_and_are_private(): void
    {
        $this->change('Digantikan', $this->andi);
        $this->change('Libur');

        Sanctum::actingAs($this->budi);
        $this->getJson('/api/me/notifikasi?per_page=1')->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.dibaca', false)
            ->assertJsonPath('data.0.tanggal', '2026-12-14 10:00:00')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.belum_dibaca', 2);
        $this->putJson('/api/me/notifikasi/baca')->assertStatus(200);
        $this->getJson('/api/me/notifikasi')->assertJsonPath('meta.belum_dibaca', 0)->assertJsonPath('data.0.dibaca', true);

        Sanctum::actingAs($this->andi);
        $this->getJson('/api/me/notifikasi')->assertJsonPath('meta.belum_dibaca', 2);

        Sanctum::actingAs($this->mo);
        $this->getJson('/api/me/notifikasi')->assertStatus(403);
        $this->putJson('/api/me/notifikasi/baca')->assertStatus(403);
    }

    public function test_fr_not_01_a_refused_change_leaves_no_notice(): void
    {
        $this->travelTo(Carbon::parse('2026-12-17 10:00:00'));
        Sanctum::actingAs($this->mo);
        $this->putJson("/api/jadwalHarian/{$this->yoga->id_jadwal_harian}", ['status' => 'Libur'])->assertStatus(400);
        $this->assertDatabaseCount('notifications', 0);
    }
}
