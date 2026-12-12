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
    private const PEGAWAI_ROLES = [1 => 'admin', 2 => 'mo', 3 => 'kasir'];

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
            $user instanceof Pegawai    => self::PEGAWAI_ROLES[(int) $user->id_role] ?? null,
            $user instanceof Member     => 'member',
            $user instanceof Instruktur => 'instruktur',
            default                     => null,
        };
    }
}
