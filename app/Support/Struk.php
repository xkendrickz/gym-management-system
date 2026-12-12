<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Receipt numbers (no_struk) are "yy.mm.<row id>". Deriving them from the
 * row's own id after insert means two cashiers saving at the same moment
 * can never get the same number (the old max(id) + 1 approach could).
 */
class Struk
{
    public static function insert(string $table, string $primaryKey, array $row): array
    {
        $id = DB::table($table)->insertGetId(
            $row + ['no_struk' => 'tmp-' . Str::uuid()],
            $primaryKey
        );

        $noStruk = now()->format('y.m') . '.' . $id;
        DB::table($table)->where($primaryKey, $id)->update(['no_struk' => $noStruk]);

        return [$id, $noStruk];
    }
}
