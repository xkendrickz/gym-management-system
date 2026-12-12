<?php

namespace Tests\Feature;

use App\Models\Instruktur;
use App\Models\Kelas;
use App\Models\Member;
use App\Models\Pegawai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * DPPL 5.1: every success is {message, data} (plus meta on lists and
 * reports), and lists are paginated (NFR-PRF-01).
 */
class ResponseEnvelopeTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRole(string $role): void
    {
        $user = match ($role) {
            'admin', 'mo', 'kasir' => Pegawai::create([
                'nama_pegawai' => $role, 'username' => $role . uniqid(),
                'password' => Hash::make('password123'), 'id_role' => ['admin' => 1, 'mo' => 2, 'kasir' => 3][$role],
            ]),
            'member'     => Member::factory()->create(),
            'instruktur' => Instruktur::factory()->create(),
        };
        Sanctum::actingAs($user);
    }

    public function test_dppl_5_1_every_get_route_without_parameters_answers_the_envelope()
    {
        $kelas = Kelas::create(['nama_kelas' => 'Yoga', 'tarif' => 50000]);
        DB::table('jadwal_umum')->insert([
            'id_instruktur' => Instruktur::factory()->create()->id_instruktur,
            'id_kelas' => $kelas->id_kelas, 'hari' => 'monday', 'jam' => '09:00:00',
        ]);

        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => str_starts_with($r->uri(), 'api/') && in_array('GET', $r->methods(), true))
            ->reject(fn ($r) => str_contains($r->uri(), '{'));

        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $role = collect($route->gatherMiddleware())
                ->first(fn ($m) => is_string($m) && str_starts_with($m, 'role:'));
            $this->actingAsRole($role ? explode(',', substr($role, 5))[0] : 'member');

            $body = $this->getJson('/' . $route->uri())->assertOk()->json();

            $this->assertArrayHasKey('message', $body, $route->uri());
            $this->assertArrayHasKey('data', $body, $route->uri());
            $this->assertSame([], array_diff(array_keys($body), ['message', 'data', 'meta']), $route->uri());
        }
    }

    public function test_nfr_prf_01_lists_are_paginated_50_per_page_and_searchable()
    {
        Member::factory()->count(55)->create();
        Member::factory()->create(['nama_member' => 'Siti Rahma']);
        $this->actingAsRole('kasir');

        $this->getJson('/api/member')->assertOk()
            ->assertJsonCount(50, 'data')
            ->assertJsonPath('meta', ['page' => 1, 'per_page' => 50, 'total' => 56, 'last_page' => 2]);
        $this->getJson('/api/member?page=2')->assertJsonCount(6, 'data');
        $this->getJson('/api/member?per_page=10')->assertJsonPath('meta.last_page', 6);
        $this->getJson('/api/member?per_page=500')->assertStatus(422);

        $this->getJson('/api/member?search=siti')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_member', 'Siti Rahma');
    }
}
