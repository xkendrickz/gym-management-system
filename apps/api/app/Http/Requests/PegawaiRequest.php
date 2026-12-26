<?php

namespace App\Http\Requests;

use App\Enums\StaffRole;
use App\Rules\MinimumAge;
use App\Rules\UsernameAvailable;
use App\Rules\UsernameFormat;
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
        $pegawai = $this->route('pegawai');
        $id = $pegawai?->getKey();

        return [
            'nama_pegawai'  => 'required|string|max:255',
            'tanggal_lahir' => ['bail', 'nullable', 'date', 'before:today', 'after:1900-01-01', new MinimumAge(config('gym.input.min_age_staff'))],
            'username'      => ['required', 'string', 'max:255', new UsernameFormat($pegawai?->username), $id ? new UsernameAvailable('pegawai', $id) : new UsernameAvailable],
            'password'      => [$id ? 'nullable' : 'required', 'string', 'min:' . config('gym.auth.password_min')],
            'id_role'       => ['required', Rule::enum(StaffRole::class)],
        ];
    }
}
