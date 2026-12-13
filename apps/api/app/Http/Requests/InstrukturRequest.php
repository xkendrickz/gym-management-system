<?php

namespace App\Http\Requests;

use App\Rules\UsernameAvailable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Create or edit an instructor (FR-ADM-02). The password is required only
 * when creating.
 */
class InstrukturRequest extends FormRequest
{
    public function rules(): array
    {
        $id = $this->route('instruktur')?->getKey();

        return [
            'nama_instruktur' => 'required|string|max:255',
            'tanggal_lahir'   => 'required|date|before:today|after:1900-01-01',
            'username'        => ['required', 'string', 'max:255', $id ? new UsernameAvailable('instruktur', $id) : new UsernameAvailable],
            'password'        => [$id ? 'nullable' : 'required', 'string', 'min:' . config('gym.auth.password_min')],
        ];
    }
}
