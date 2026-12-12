<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\Member;
use App\Models\Instruktur;
use App\Models\Pegawai;

class AuthController extends Controller
{
    public function loginAndroid(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($locked = $this->lockedOut($request)) {
            return $locked;
        }

        $accounts = [
            'member'     => Member::class,
            'instruktur' => Instruktur::class,
            'pegawai'    => Pegawai::class,
        ];

        foreach ($accounts as $userType => $model) {
            $user = $model::where('username', $request->username)->first();
            if ($user && Hash::check($request->password, $user->password)) {
                // The app's staff screens are for the MO (and admin); the kasir works on the web
                if ($user instanceof Pegawai && (int) $user->id_role === 3) {
                    RateLimiter::clear($this->throttleKey($request));
                    return response()->json(['message' => 'Kasir menggunakan portal web, bukan aplikasi.'], 403);
                }
                return $this->loggedIn($request, $user, $userType, 'mobile');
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

        $pegawai = Pegawai::where('username', $request->username)->first();
        if (!$pegawai || !Hash::check($request->password, $pegawai->password)) {
            return $this->failed($request);
        }

        return $this->loggedIn($request, $pegawai, 'pegawai', 'web');
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout berhasil.']);
    }

    /**
     * Failed logins are counted per username and IP (NFR-SEC-04).
     */
    private function throttleKey(Request $request): string
    {
        return 'login|' . mb_strtolower((string) $request->input('username')) . '|' . $request->ip();
    }

    private function lockedOut(Request $request)
    {
        $key = $this->throttleKey($request);
        if (!RateLimiter::tooManyAttempts($key, config('gym.auth.max_login_attempts'))) {
            return null;
        }

        $seconds = RateLimiter::availableIn($key);
        return response()->json([
            'message' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
        ], 429)->header('Retry-After', $seconds);
    }

    private function failed(Request $request)
    {
        RateLimiter::hit($this->throttleKey($request), config('gym.auth.login_decay_seconds'));
        return response()->json(['message' => 'Username atau password salah.'], 401);
    }

    /**
     * Tokens expire after the configured number of days (NFR-SEC-05).
     */
    private function loggedIn(Request $request, Model $user, string $userType, string $client)
    {
        RateLimiter::clear($this->throttleKey($request));

        $expiresAt = now()->addDays(config("gym.auth.token_days.{$client}"));
        $token = $user->createToken($client, ['*'], $expiresAt)->plainTextToken;

        return response()->json([
            'message'    => 'Login berhasil.',
            'token'      => $token,
            'expires_at' => $expiresAt->toIso8601String(),
            'userType'   => $userType,
            'data'       => $user,
        ]);
    }
}
