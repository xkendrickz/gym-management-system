<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Receipt numbers (no_struk) are "yy.mm.<row id>". Deriving them from the
 * row's own id after insert means two cashiers saving at the same moment
 * can never get the same number (the old max(id) + 1 approach could).
 */
class Struk
{
    /**
     * Create a receipt row and give it its number.
     *
     * @template T of Model
     *
     * @param  class-string<T>  $model
     * @return T
     */
    public static function create(string $model, array $attributes): Model
    {
        $row = $model::create($attributes + ['no_struk' => 'tmp-' . Str::uuid()]);
        $row->update(['no_struk' => self::number($row->getKey())]);

        return $row;
    }

    public static function number(int $id): string
    {
        return now()->format('y.m') . '.' . $id;
    }
}
