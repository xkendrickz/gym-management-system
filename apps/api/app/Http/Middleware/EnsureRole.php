<?php

namespace App\Http\Middleware;

use App\Models\Instruktur;
use App\Models\Member;
use App\Models\Pegawai;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts a route to some roles: `role:admin,mo`.
 *
 * Roles: admin, mo, kasir (pegawai.id_role 1, 2, 3), member, instruktur.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!in_array(self::roleOf($request->user()), $roles, true)) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke fitur ini.'], 403);
        }

        return $next($request);
    }

    public static function roleOf($user): ?string
    {
        return match (true) {
            $user instanceof Pegawai    => $user->id_role->key(),
            $user instanceof Member     => 'member',
            $user instanceof Instruktur => 'instruktur',
            default                     => null,
        };
    }
}
