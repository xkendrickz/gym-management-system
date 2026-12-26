<?php

namespace App\Http\Requests;

use App\Rules\MinimumAge;
use App\Rules\UsernameAvailable;
use App\Rules\UsernameFormat;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Create or edit an instructor (FR-ADM-02). The password is required only
 * when creating.
 */
class InstrukturRequest extends FormRequest
{
    public function rules(): array
    {
        $instruktur = $this->route('instruktur');
        $id = $instruktur?->getKey();

        return [
            'nama_instruktur' => 'required|string|max:255',
            'tanggal_lahir'   => ['bail', 'required', 'date', 'before:today', 'after:1900-01-01', new MinimumAge(config('gym.input.min_age_staff'))],
            'username'        => ['required', 'string', 'max:255', new UsernameFormat($instruktur?->username), $id ? new UsernameAvailable('instruktur', $id) : new UsernameAvailable],
            'password'        => [$id ? 'nullable' : 'required', 'string', 'min:' . config('gym.auth.password_min')],
        ];
    }
}
