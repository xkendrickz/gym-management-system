<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Create or edit a class and its tarif per session (FR-ADM-03).
 */
class KelasRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nama_kelas' => 'required|string|max:255',
            'tarif'      => 'required|numeric|multiple_of:1|min:0|max:' . config('gym.input.max_amount'),
        ];
    }
}
