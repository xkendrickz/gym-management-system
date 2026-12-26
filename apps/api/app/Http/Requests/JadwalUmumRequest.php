<?php

namespace App\Http\Requests;

use App\Models\JadwalUmum;
use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create or edit a weekly slot (FR-SCH-01). On edit, class and instructor
 * may be left out to keep them.
 */
class JadwalUmumRequest extends FormRequest
{
    public function rules(): array
    {
        $required = $this->route('jadwalUmum') ? 'sometimes' : 'required';

        return [
            'hari'          => ['required', Rule::in(JadwalUmum::DAYS)],
            'id_kelas'      => ['bail', $required, 'integer', Rule::exists('kelas', 'id_kelas')->whereNull('deleted_at')],
            'id_instruktur' => ['bail', $required, 'integer', Rule::exists('instruktur', 'id_instruktur')->whereNull('deleted_at')],
            'jam'           => ['bail', 'required', 'date_format:H:i,H:i:s', $this->withinOpeningHours(...)],
        ];
    }

    /**
     * Classes start while the gym is open.
     */
    private function withinOpeningHours(string $attribute, mixed $value, Closure $fail): void
    {
        ['first_start' => $first, 'last_start' => $last] = config('gym.kelas');
        $jam = Carbon::parse($value)->format('H:i');

        if ($jam < $first || $jam > $last) {
            $fail("Kelas hanya bisa dimulai antara pukul {$first} dan {$last}.");
        }
    }

    /**
     * The validated slot with the time as H:i:s.
     *
     * @return array{hari: string, jam: string, id_kelas?: int, id_instruktur?: int}
     */
    public function slot(): array
    {
        $data = $this->validated();
        $data['jam'] = Carbon::parse($data['jam'])->format('H:i:s');

        return $data;
    }
}
