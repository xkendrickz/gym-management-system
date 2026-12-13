<?php

namespace Tests\Feature;

use App\Models\Instruktur;
use App\Models\Pegawai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class IzinTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsMO(): Pegawai
    {
        $mo = Pegawai::create([
            'nama_pegawai' => 'Manajer Operasional',
            'username'     => 'mo01',
            'password'     => Hash::make('password'),
            'id_role'      => 2,
        ]);
        Sanctum::actingAs($mo);

        return $mo;
    }

    private function createJadwalHarian(int $idInstruktur): int
    {
        $kelas = DB::table('kelas')->insertGetId([
            'nama_kelas' => 'Yoga',
            'tarif'      => 50000,
        ], 'id_kelas');
        $jadwalUmum = DB::table('jadwal_umum')->insertGetId([
            'id_instruktur' => $idInstruktur,
            'id_kelas'      => $kelas,
            'hari'          => 'monday',
            'jam'           => '07:00:00',
        ], 'id_jadwal_umum');

        return $this->insertSession([
            'id_jadwal_umum' => $jadwalUmum,
            'hari'           => now()->addDays(7)->toDateString(),
        ], 'id_jadwal_harian');
    }

    #[Group('FR-LEV-01')]
    public function test_instruktur_can_submit_izin()
    {
        $instruktur  = Instruktur::create([
            'nama_instruktur' => 'Instruktur Test',
            'username'        => 'instruktur01',
            'password'        => Hash::make('password'),
        ]);
        Sanctum::actingAs($instruktur);
        $idJadwal = $this->createJadwalHarian($instruktur->id_instruktur);

        $this->postJson('/api/izin', [
            'id_instruktur'    => $instruktur->id_instruktur,
            'id_jadwal_harian' => $idJadwal,
            'detail_izin'      => 'Sakit demam',
            'tanggal_izin'     => now()->addDays(7)->toDateString(),
        ])
            ->assertStatus(201);

        $this->assertDatabaseHas('izin', [
            'id_instruktur' => $instruktur->id_instruktur,
            'konfirmasi'    => 0,
        ]);
    }

    #[Group('FR-LEV-02')]
    public function test_mo_can_confirm_izin()
    {
        $this->actingAsMO();

        // create referenced records first
        $instruktur = Instruktur::create([
            'nama_instruktur' => 'Instruktur Test',
            'username'        => 'instruktur01',
            'password'        => Hash::make('password'),
        ]);

        $idJadwal = $this->createJadwalHarian($instruktur->id_instruktur);

        $izinId = DB::table('izin')->insertGetId([
            'id_instruktur'    => $instruktur->id_instruktur,
            'id_jadwal_harian' => $idJadwal,
            'detail_izin'      => 'Sakit',
            'tanggal_izin'     => now()->toDateString(),
            'konfirmasi'       => 0,
        ], 'id_izin');

        $this->putJson("/api/izin/{$izinId}")
            ->assertStatus(200)
            ->assertJsonPath('message', 'Izin berhasil dikonfirmasi.');

        $this->assertDatabaseHas('izin', [
            'id_izin'    => $izinId,
            'konfirmasi' => 1,
        ]);
    }

    public function test_izin_requires_all_fields()
    {
        Sanctum::actingAs(Instruktur::create([
            'nama_instruktur' => 'Instruktur Test',
            'username'        => 'instruktur01',
            'password'        => Hash::make('password'),
        ]));

        $this->postJson('/api/izin', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'id_jadwal_harian',
                'detail_izin',
            ]);
    }
}
