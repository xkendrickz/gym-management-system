<?php

namespace App\Http\Controllers;

use App\Enums\StaffRole;
use App\Http\Middleware\EnsureRole;
use App\Http\Resources\InstrukturResource;
use App\Http\Resources\MemberResource;
use App\Http\Resources\PegawaiResource;
use App\Models\Instruktur;
use App\Models\Member;
use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    // Usernames are unique across the three tables (UsernameAvailable)
    private const ACCOUNTS = [
        'member'     => Member::class,
        'instruktur' => Instruktur::class,
        'pegawai'    => Pegawai::class,
    ];

    public function loginAndroid(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($locked = $this->lockedOut($request)) {
            return $locked;
        }

        foreach (self::ACCOUNTS as $userType => $model) {
            $user = $this->findByUsername($model, $request->username);
            if ($user && Hash::check($request->password, $user->password)) {
                // The app's staff screens are for the MO (and admin); the kasir works on the web
                if ($user instanceof Pegawai && $user->id_role === StaffRole::Kasir) {
                    RateLimiter::clear($this->throttleKey($request));

                    return response()->json(['message' => 'Kasir menggunakan portal web, bukan aplikasi.'], 403);
                }

                return $this->loggedIn($request, $user, $userType, 'mobile');
            }
        }

        return $this->failed($request);
    }

    /**
     * One sign-in for the web app: staff get the staff portal, members and
     * instructors the member/instructor screens. `role` tells the app which:
     * admin, mo, kasir, member or instruktur.
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($locked = $this->lockedOut($request)) {
            return $locked;
        }

        foreach (self::ACCOUNTS as $userType => $model) {
            $user = $this->findByUsername($model, $request->username);
            if ($user && Hash::check($request->password, $user->password)) {
                return $this->loggedIn($request, $user, $userType, $user instanceof Pegawai ? 'web' : 'mobile');
            }
        }

        return $this->failed($request);
    }

    public function loginWeb(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($locked = $this->lockedOut($request)) {
            return $locked;
        }

        $pegawai = $this->findByUsername(Pegawai::class, $request->username);
        if (!$pegawai || !Hash::check($request->password, $pegawai->password)) {
            return $this->failed($request);
        }

        return $this->loggedIn($request, $pegawai, 'pegawai', 'web');
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->ok(null, 'Logout berhasil.');
    }

    /**
     * Usernames match without regard to case, like the uniqueness rule, so
     * "Admin" signs in as "admin" on Postgres too.
     *
     * @param  class-string<Member|Instruktur|Pegawai>  $model
     */
    private function findByUsername(string $model, string $username): Member|Instruktur|Pegawai|null
    {
        return $model::whereRaw('LOWER(username) = ?', [mb_strtolower($username)])->first();
    }

    /**
     * Failed logins are counted per username and IP (NFR-SEC-04).
     */
    private function throttleKey(Request $request): string
    {
        return 'login|' . mb_strtolower((string) $request->input('username')) . '|' . $request->ip();
    }

    /**
     * And per IP alone, so trying one password on many usernames is slowed too.
     */
    private function ipThrottleKey(Request $request): string
    {
        return 'login-ip|' . $request->ip();
    }

    private function lockedOut(Request $request)
    {
        $limits = [
            $this->throttleKey($request)   => config('gym.auth.max_login_attempts'),
            $this->ipThrottleKey($request) => config('gym.auth.max_login_attempts_per_ip'),
        ];

        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $seconds = RateLimiter::availableIn($key);

                return response()->json([
                    'message' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
                ], 429)->header('Retry-After', (string) $seconds);
            }
        }

        return null;
    }

    private function failed(Request $request)
    {
        RateLimiter::hit($this->throttleKey($request), config('gym.auth.login_decay_seconds'));
        RateLimiter::hit($this->ipThrottleKey($request), config('gym.auth.login_decay_seconds'));

        return response()->json(['message' => 'Username atau password salah.'], 401);
    }

    /**
     * Tokens expire after the configured number of days (NFR-SEC-05).
     */
    private function loggedIn(Request $request, Member|Instruktur|Pegawai $user, string $userType, string $client)
    {
        RateLimiter::clear($this->throttleKey($request));

        $expiresAt = now()->addDays(config("gym.auth.token_days.{$client}"));
        $token = $user->createToken($client, ['*'], $expiresAt)->plainTextToken;

        return $this->ok([
            'token'      => $token,
            'expires_at' => $expiresAt->toIso8601String(),
            'userType'   => $userType,
            'role'       => EnsureRole::roleOf($user),
            'user'       => match (true) {
                $user instanceof Member     => new MemberResource($user),
                $user instanceof Instruktur => new InstrukturResource($user),
                default                     => new PegawaiResource($user),
            },
        ], 'Login berhasil.');
    }
}
