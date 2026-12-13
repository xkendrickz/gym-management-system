<?php

namespace App\Http\Requests;

use App\Rules\EmailAvailable;
use App\Rules\UsernameAvailable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Register or edit a member (FR-MEM-01, FR-MEM-02). The password is
 * required only when registering, and the username may be left out on edit.
 */
class MemberRequest extends FormRequest
{
    public function rules(): array
    {
        $id = $this->route('member')?->getKey();

        return [
            'nama_member'   => 'required|string|max:255',
            'alamat'        => 'required|string',
            'tanggal_lahir' => 'required|date|before:today|after:1900-01-01',
            'telepon'       => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 -]{5,19}$/'],
            'email'         => ['required', 'email', 'max:255', new EmailAvailable($id)],
            'username'      => [$id ? 'sometimes' : 'required', 'required', 'string', 'max:255', $id ? new UsernameAvailable('member', $id) : new UsernameAvailable],
            'password'      => [$id ? 'nullable' : 'required', 'string', 'min:' . config('gym.auth.password_min')],
        ];
    }
}
