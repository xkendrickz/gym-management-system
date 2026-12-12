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
 * Requirements checked across the codebase rather than through one
 * endpoint, and the check that every SKPL requirement has a test.
 */
class RequirementsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Requirements that no automated test can cover, with the reason.
     */
    private const NOT_TESTABLE = [
        'NFR-DAT-03' => 'Daily backups and restore drills are a Railway setting, not code.',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:00:00')); // a Monday
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function kasir(): Pegawai
    {
        return Pegawai::create([
            'nama_pegawai' => 'Kasir', 'username' => 'kasir_' . uniqid(),
            'password' => Hash::make('password123'), 'id_role' => 3,
        ]);
    }

    private function activeMember(float $balance = 500000): Member
    {
        return Member::factory()->create([
            'status' => 1,
            'masa_aktif' => Carbon::today()->addYear()->toDateString(),
            'sisa_deposit_reguler' => $balance,
        ]);
    }

    private function sessionOnDate(string $date): int
    {
        $umum = DB::table('jadwal_umum')->insertGetId([
            'id_instruktur' => Instruktur::factory()->create()->id_instruktur,
            'id_kelas'      => Kelas::create(['nama_kelas' => 'Yoga ' . uniqid(), 'tarif' => 50000])->id_kelas,
            'hari'          => 'wednesday',
            'jam'           => '09:00:00',
        ], 'id_jadwal_umum');

        return $this->insertSession(['id_jadwal_umum' => $umum, 'hari' => $date]);
    }

    /** SQL run by $action, lower-cased. */
    private function queriesOf(callable $action): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $action();
        DB::disableQueryLog();

        return array_map(fn ($q) => strtolower($q['query']), DB::getQueryLog());
    }

    private function assertLocksMemberRow(array $queries, string $what): void
    {
        $locked = array_filter($queries, fn ($sql) => str_contains($sql, 'from "member"') && str_contains($sql, 'for update'));
        $this->assertNotEmpty($locked, "{$what} must lock the member row before changing it");
    }

    #[Group('NFR-CON-01')]
    public function test_nfr_con_01_balance_and_capacity_changes_lock_the_member_row_first()
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('SQLite has no row locks; this runs in the Postgres job.');
        }

        $kasir = $this->kasir();
        $member = $this->activeMember();
        $session = $this->sessionOnDate('2026-12-16');

        Sanctum::actingAs($kasir);
        $this->assertLocksMemberRow($this->queriesOf(fn () => $this->postJson('/api/depositReguler', [
            'id_member' => $member->id_member, 'deposit' => 100000,
        ])->assertStatus(201)), 'A top-up');

        $this->assertLocksMemberRow($this->queriesOf(fn () => $this->postJson('/api/aktivasi', [
            'id_member' => $member->id_member,
        ])->assertStatus(201)), 'An activation');

        Sanctum::actingAs($member->fresh());
        $this->assertLocksMemberRow($this->queriesOf(fn () => $this->postJson('/api/bookingGym', [
            'tanggal' => '2026-12-15', 'slot_waktu' => '07:00',
        ])->assertStatus(201)), 'A gym booking');

        $this->assertLocksMemberRow($this->queriesOf(fn () => $this->postJson('/api/bookingKelas', [
            'id_jadwal_harian' => $session,
        ])->assertStatus(201)), 'A class booking');
    }

    #[Group('NFR-MNT-01')]
    public function test_nfr_mnt_01_business_values_come_from_config_gym()
    {
        config([
            'gym.membership.price' => 1000000,
            'gym.gym.capacity'     => 1,
            'gym.gym.slots'        => ['08:00:00'],
        ]);

        $member = $this->activeMember(0);
        Sanctum::actingAs($this->kasir());
        $this->postJson('/api/aktivasi', ['id_member' => $member->id_member])->assertStatus(201);
        $this->assertEquals(1000000, (float) DB::table('aktivasi')->where('id_member', $member->id_member)->value('harga'));

        Sanctum::actingAs($member->fresh());
        $this->getJson('/api/slotGym?tanggal=2026-12-15')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.kapasitas', 1);
        $this->postJson('/api/bookingGym', ['tanggal' => '2026-12-15', 'slot_waktu' => '07:00'])
            ->assertStatus(400)->assertJsonPath('message', 'Slot waktu tidak tersedia.');
        $this->postJson('/api/bookingGym', ['tanggal' => '2026-12-15', 'slot_waktu' => '08:00'])->assertStatus(201);

        Sanctum::actingAs($this->activeMember());
        $this->postJson('/api/bookingGym', ['tanggal' => '2026-12-15', 'slot_waktu' => '08:00'])
            ->assertStatus(400)->assertJsonPath('message', 'Slot gym ini sudah penuh.');
    }

    #[Group('NFR-PLT-01')]
    public function test_nfr_plt_01_the_app_supports_android_8()
    {
        $gradle = file_get_contents(base_path('../android/app/build.gradle'));
        $this->assertMatchesRegularExpression('/minSdk\s+26\b/', $gradle);
    }

    /**
     * Each requirement has at least one test that names its ID: a
     * #[Group('FR-…')] attribute or a test name such as test_fr_aut_01_…,
     * in the API, web or Android tests.
     */
    #[Group('NFR-MNT-02')]
    public function test_nfr_mnt_02_every_requirement_has_a_test_naming_it()
    {
        $requirements = require base_path('tests/requirements.php');
        $named = $this->namedInTests();

        $missing = [];
        foreach (array_keys($requirements) as $id) {
            $key = strtolower(str_replace('-', '', $id));
            if (!isset(self::NOT_TESTABLE[$id]) && !str_contains($named, "|{$key}|")) {
                $missing[] = $id;
            }
        }

        $this->assertSame([], $missing, 'Requirements without a test naming their ID');
        $this->assertSame([], array_diff(array_keys(self::NOT_TESTABLE), array_keys($requirements)));
    }

    /**
     * Requirement IDs found in test declarations, normalised to "|fraut01|".
     */
    private function namedInTests(): string
    {
        $roots = [
            base_path('tests'),
            base_path('../web/test'),
            base_path('../android/app/src/test'),
        ];
        // Lines that declare a test or tag one
        $declaration = '/#\[Group\(|function test_|\b(?:it|test|describe)(?:\.each\([^)]*\))?\(|\bfun\s+\w+\s*\(/';
        $id = '/(?<![a-z])(n?fr)[-_ ]?([a-z]{3})[-_ ]?(\d{2})/i';

        $found = '|';
        foreach ($roots as $root) {
            if (!is_dir($root)) {
                continue;
            }
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if (!preg_match('/\.(php|ts|kt)$/', $file->getFilename())) {
                    continue;
                }
                foreach (file($file->getPathname()) as $line) {
                    if (!preg_match($declaration, $line)) {
                        continue;
                    }
                    // camelCase Kotlin names: nfrUse01 -> nfr Use 01
                    $line = preg_replace('/([a-z])([A-Z])/', '$1_$2', $line);
                    preg_match_all($id, $line, $m, PREG_SET_ORDER);
                    foreach ($m as $match) {
                        $found .= strtolower($match[1] . $match[2] . $match[3]) . '|';
                    }
                }
            }
        }

        return $found;
    }
}
