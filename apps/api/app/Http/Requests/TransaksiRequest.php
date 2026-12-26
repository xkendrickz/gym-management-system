<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A kasir transaction for a member: activation, top-up or class package.
 * The route decides which fields apply.
 */
class TransaksiRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'id_member'  => ['bail', 'required', 'integer', Rule::exists('member', 'id_member')->whereNull('deleted_at')],
            'id_pegawai' => 'bail|nullable|integer|exists:pegawai,id_pegawai',
        ];

        return $rules + match ($this->route()?->getName()) {
            'api.depositReguler.store' => [
                'deposit' => 'required|numeric|multiple_of:1|min:1|max:' . config('gym.input.max_amount'),
            ],
            'api.depositKelas.store' => [
                'id_kelas' => ['bail', 'required', 'integer', Rule::exists('kelas', 'id_kelas')->whereNull('deleted_at')],
                'deposit'  => ['required', Rule::in(array_keys(config('gym.paket.sessions')))],
            ],
            default => [],
        };
    }
}
