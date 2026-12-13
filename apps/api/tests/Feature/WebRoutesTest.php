<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * routes/web.php used to register resource routes for pegawai, departemen and
 * proyek without any auth middleware, so anyone could list staff accounts and
 * create an admin. These tests keep app routes behind a Sanctum token.
 */
class WebRoutesTest extends TestCase
{
    use RefreshDatabase;

    #[Group('NFR-SEC-01')]
    public function test_guest_cannot_list_or_create_staff_through_web_routes()
    {
        Pegawai::create([
            'nama_pegawai' => 'Admin',
            'username'     => 'admin01',
            'password'     => Hash::make('password'),
            'id_role'      => 1,
        ]);

        $this->getJson('/pegawai')->assertNotFound();

        $this->postJson('/pegawai', [
            'nama_pegawai' => 'Intruder',
            'username'     => 'intruder',
            'password'     => 'secret12',
            'id_role'      => 1,
        ])->assertNotFound();

        $this->assertSame(1, Pegawai::count());
    }

    public function test_leftover_departemen_and_proyek_routes_are_gone()
    {
        $this->getJson('/departemen')->assertNotFound();
        $this->getJson('/proyek')->assertNotFound();
    }

    #[Group('NFR-SEC-01')]
    public function test_every_app_route_except_logins_and_guest_schedule_requires_a_token()
    {
        // The logins, and the weekly schedule shown on the app's guest screen
        $public = ['api/login', 'api/loginAndroid', 'api/loginWeb', 'api/jadwalPublik'];

        $open = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->getActionName(), 'App\\Http\\Controllers\\'))
            ->reject(fn ($route) => in_array($route->uri(), $public, true))
            ->reject(fn ($route) => in_array('auth:sanctum', $route->gatherMiddleware(), true))
            ->map(fn ($route) => implode('|', $route->methods()) . ' ' . $route->uri())
            ->values()
            ->all();

        $this->assertSame([], $open, 'Routes reachable without a token: ' . implode(', ', $open));
    }
}
