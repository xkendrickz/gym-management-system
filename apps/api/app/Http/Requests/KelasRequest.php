<?php

namespace App\Http\Requests;

use App\Models\Kelas;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Create or edit a class and its tarif per session (FR-ADM-03).
 */
class KelasRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nama_kelas' => ['bail', 'required', 'string', 'max:255', $this->uniqueName(...)],
            'tarif'      => 'required|numeric|multiple_of:1|min:0|max:' . config('gym.input.max_amount'),
        ];
    }

    /**
     * Two classes with one name can't be told apart in the schedule. Letter
     * case is ignored, and the name of a deleted class may be used again.
     */
    private function uniqueName(string $attribute, mixed $value, Closure $fail): void
    {
        $taken = Kelas::whereRaw('LOWER(nama_kelas) = ?', [mb_strtolower($value)])
            ->whereKeyNot($this->route('kelas')?->getKey() ?? 0)
            ->exists();

        if ($taken) {
            $fail('Nama kelas sudah digunakan.');
        }
    }
}
