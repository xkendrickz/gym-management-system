<?php

namespace App\Http\Requests;

use App\Enums\StaffRole;
use App\Rules\UsernameAvailable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create or edit a staff account (FR-ADM-01). The password is required
 * only when creating.
 */
class PegawaiRequest extends FormRequest
{
    public function rules(): array
    {
        $id = $this->route('pegawai')?->getKey();

        return [
            'nama_pegawai'  => 'required|string|max:255',
            'tanggal_lahir' => 'nullable|date|before:today|after:1900-01-01',
            'username'      => ['required', 'string', 'max:255', $id ? new UsernameAvailable('pegawai', $id) : new UsernameAvailable],
            'password'      => [$id ? 'nullable' : 'required', 'string', 'min:' . config('gym.auth.password_min')],
            'id_role'       => ['required', Rule::enum(StaffRole::class)],
        ];
    }
}
