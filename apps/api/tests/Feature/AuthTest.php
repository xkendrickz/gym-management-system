<?php

namespace Tests\Feature;

use App\Models\Instruktur;
use App\Models\Member;
use App\Models\Pegawai;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function makePegawai(int $role): Pegawai
    {
        return Pegawai::create([
            'nama_pegawai' => 'Test Pegawai',
            'username'     => 'testuser',
            'password'     => Hash::make('password123'),
            'id_role'      => $role,
        ]);
    }

    #[Group('FR-AUT-01')]
    public function test_admin_can_login_via_web()
    {
        $this->makePegawai(1);

        $this->postJson('/api/loginWeb', [
            'username' => 'testuser',
            'password' => 'password123',
        ])
            ->assertStatus(200)
            ->assertJsonStructure(['message', 'data' => ['token', 'expires_at', 'userType', 'user']])
            ->assertJsonPath('data.user.id_role', 1);
    }

    #[Group('FR-AUT-01')]
    public function test_kasir_can_login_via_web()
    {
        $this->makePegawai(3);

        $this->postJson('/api/loginWeb', [
            'username' => 'testuser',
            'password' => 'password123',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.user.id_role', 3);
    }

    #[Group('FR-AUT-01')]
    public function test_login_fails_with_wrong_password()
    {
        $this->makePegawai(3);

        $this->postJson('/api/loginWeb', [
            'username' => 'testuser',
            'password' => 'wrongpassword',
        ])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Username atau password salah.');
    }

    public function test_login_requires_username_and_password()
    {
        $this->postJson('/api/loginWeb', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['username', 'password']);
    }

    #[Group('FR-AUT-02')]
    public function test_member_can_login_via_android()
    {
        Member::create([
            'nama_member' => 'Test Member',
            'username'    => 'member01',
            'password'    => Hash::make('password123'),
        ]);

        $this->postJson('/api/loginAndroid', [
            'username' => 'member01',
            'password' => 'password123',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.userType', 'member');
    }

    #[Group('FR-AUT-02')]
    public function test_instruktur_can_login_via_android()
    {
        Instruktur::create([
            'nama_instruktur' => 'Test Instruktur',
            'username'        => 'instruktur01',
            'password'        => Hash::make('password123'),
        ]);

        $this->postJson('/api/loginAndroid', [
            'username' => 'instruktur01',
            'password' => 'password123',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.userType', 'instruktur');
    }

    #[Group('FR-AUT-03')]
    public function test_authenticated_user_can_logout()
    {
        $pegawai = $this->makePegawai(3);
        Sanctum::actingAs($pegawai);

        $this->postJson('/api/logout')
            ->assertStatus(200)
            ->assertJsonPath('message', 'Logout berhasil.');
    }

    // NFR-SEC-04: five failed attempts per username and IP, then 429
    #[Group('NFR-SEC-04')]
    public function test_login_is_locked_after_five_failed_attempts()
    {
        $this->makePegawai(1);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/loginWeb', ['username' => 'testuser', 'password' => 'wrong'])
                ->assertStatus(401);
        }

        // Even the right password is refused while locked out
        $this->postJson('/api/loginWeb', ['username' => 'testuser', 'password' => 'password123'])
            ->assertStatus(429)
            ->assertHeader('Retry-After');

        $this->postJson('/api/loginAndroid', ['username' => 'testuser', 'password' => 'password123'])
            ->assertStatus(429);
    }

    #[Group('NFR-SEC-04')]
    public function test_successful_login_resets_the_failed_attempt_count()
    {
        $this->makePegawai(1);

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/loginWeb', ['username' => 'testuser', 'password' => 'wrong']);
        }
        $this->postJson('/api/loginWeb', ['username' => 'testuser', 'password' => 'password123'])->assertOk();
        $this->postJson('/api/loginWeb', ['username' => 'testuser', 'password' => 'wrong'])->assertStatus(401);
        $this->postJson('/api/loginWeb', ['username' => 'testuser', 'password' => 'password123'])->assertOk();
    }

    // NFR-SEC-05: web tokens last 7 days, Android tokens 30
    #[Group('NFR-SEC-05')]
    public function test_tokens_expire()
    {
        $this->makePegawai(1);

        $web = $this->postJson('/api/loginWeb', ['username' => 'testuser', 'password' => 'password123'])
            ->assertOk()->json('data');
        $mobile = $this->postJson('/api/loginAndroid', ['username' => 'testuser', 'password' => 'password123'])
            ->assertOk()->json('data');

        $this->assertEqualsWithDelta(now()->addDays(7)->timestamp, Carbon::parse($web['expires_at'])->timestamp, 5);
        $this->assertEqualsWithDelta(now()->addDays(30)->timestamp, Carbon::parse($mobile['expires_at'])->timestamp, 5);

        $this->withToken($web['token'])->getJson('/api/pegawai')->assertOk();

        $this->travel(8)->days();
        $this->app['auth']->forgetGuards();
        $this->withToken($web['token'])->getJson('/api/pegawai')->assertStatus(401);
        $this->app['auth']->forgetGuards();
        $this->withToken($mobile['token'])->getJson('/api/pegawai')->assertOk();
    }

    #[Group('NFR-SEC-05')]
    public function test_deleting_a_staff_account_revokes_its_tokens()
    {
        $admin = $this->makePegawai(1);
        $kasir = Pegawai::create([
            'nama_pegawai' => 'Kasir', 'username' => 'kasir2',
            'password' => Hash::make('password123'), 'id_role' => 3,
        ]);
        $kasir->createToken('web');

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/pegawai/{$kasir->id_pegawai}")->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_type' => Pegawai::class, 'tokenable_id' => $kasir->id_pegawai,
        ]);
    }

    // FR-AUT-02: one username space across members, instructors and staff
    public function test_username_must_be_unique_across_account_types()
    {
        Sanctum::actingAs($this->makePegawai(1));
        Member::factory()->create(['username' => 'budi']);

        $this->postJson('/api/pegawai', [
            'nama_pegawai' => 'Budi', 'username' => 'Budi',
            'password' => 'password123', 'id_role' => 3,
        ])->assertStatus(422)->assertJsonValidationErrors('username');

        $this->postJson('/api/instruktur', [
            'nama_instruktur' => 'Budi', 'tanggal_lahir' => '1990-01-01',
            'username' => 'budi', 'password' => 'password123',
        ])->assertStatus(422)->assertJsonValidationErrors('username');
    }

    #[Group('NFR-SEC-06')]
    public function test_password_needs_eight_characters()
    {
        Sanctum::actingAs($this->makePegawai(1));

        $this->postJson('/api/pegawai', [
            'nama_pegawai' => 'Short', 'username' => 'short',
            'password' => '1234567', 'id_role' => 3,
        ])->assertStatus(422)->assertJsonValidationErrors('password');
    }

    #[Group('NFR-SEC-06')]
    public function test_seeder_skips_demo_accounts_unless_asked()
    {
        config(['gym.seed_demo' => false]);
        $this->seed();
        $this->assertDatabaseMissing('pegawai', ['username' => 'admin']);

        config(['gym.seed_demo' => true]);
        $this->seed();
        $this->assertDatabaseHas('pegawai', ['username' => 'admin']);
    }

    #[Group('NFR-TIM-01')]
    public function test_app_runs_on_jakarta_time()
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('Asia/Jakarta', now()->tzName);
    }

    // NFR-SEC-04: a per-IP limit slows one password tried on many usernames
    #[Group('NFR-SEC-04')]
    public function test_login_is_locked_per_ip_across_usernames()
    {
        $this->makePegawai(1);

        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/loginWeb', ['username' => "user{$i}", 'password' => 'guess'])
                ->assertStatus(401);
        }

        $this->postJson('/api/loginWeb', ['username' => 'testuser', 'password' => 'password123'])
            ->assertStatus(429);
    }

    #[Group('FR-AUT-01')]
    public function test_username_matches_without_regard_to_case()
    {
        $this->makePegawai(1);

        $this->postJson('/api/loginWeb', ['username' => 'TestUser', 'password' => 'password123'])
            ->assertOk();
    }

    // The web app signs in every account type and names its role
    #[Group('FR-AUT-01')]
    public function test_one_login_names_the_role_of_each_account_type()
    {
        $this->makePegawai(3);
        Member::factory()->create(['username' => 'm1', 'password' => Hash::make('password123')]);
        Instruktur::factory()->create(['username' => 'i1', 'password' => Hash::make('password123')]);

        $this->postJson('/api/login', ['username' => 'testuser', 'password' => 'password123'])
            ->assertOk()->assertJsonPath('data.role', 'kasir')->assertJsonPath('data.userType', 'pegawai');
        $this->postJson('/api/login', ['username' => 'm1', 'password' => 'password123'])
            ->assertOk()->assertJsonPath('data.role', 'member');
        $this->postJson('/api/login', ['username' => 'i1', 'password' => 'password123'])
            ->assertOk()->assertJsonPath('data.role', 'instruktur');
        $this->postJson('/api/login', ['username' => 'm1', 'password' => 'wrong'])
            ->assertStatus(401);
    }
}
