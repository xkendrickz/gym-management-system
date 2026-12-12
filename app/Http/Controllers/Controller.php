<?php

namespace App\Http\Controllers;

use App\Models\Instruktur;
use App\Models\Member;
use App\Models\Pegawai;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * The staff member recording a transaction: the logged-in pegawai when
     * there is one, otherwise the id_pegawai sent with the request.
     */
    protected function cashierId(Request $request): ?int
    {
        $user = $request->user();

        if ($user instanceof Pegawai) {
            return $user->id_pegawai;
        }

        return $request->input('id_pegawai');
    }

    /**
     * Members and instructors may only read their own records. Staff may read anyone's.
     */
    protected function abortUnlessSelf(Request $request, $id): void
    {
        $user = $request->user();

        $own = match (true) {
            $user instanceof Member     => $user->id_member,
            $user instanceof Instruktur => $user->id_instruktur,
            default                     => null,
        };

        if ($own !== null && (int) $own !== (int) $id) {
            abort(response()->json(['message' => 'Anda tidak memiliki akses ke data ini.'], 403));
        }
    }
}
