<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Members, instructors and staff log in through the same Android screen, so a
 * username must be unique across all three tables, not only within one.
 */
class UsernameAvailable implements ValidationRule
{
    private const TABLES = [
        'member'     => 'id_member',
        'instruktur' => 'id_instruktur',
        'pegawai'    => 'id_pegawai',
    ];

    /**
     * @param string|null $ignoreTable the table of the account being edited
     * @param int|string|null $ignoreId its key, so it may keep its own username
     */
    public function __construct(private ?string $ignoreTable = null, private $ignoreId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (self::TABLES as $table => $key) {
            // Deactivated accounts keep their username, so it is not reused
            $query = DB::table($table)->whereRaw('LOWER(username) = ?', [mb_strtolower((string) $value)]);
            if ($table === $this->ignoreTable && $this->ignoreId !== null) {
                $query->where($key, '!=', $this->ignoreId);
            }
            if ($query->exists()) {
                $fail('Username sudah digunakan.');
                return;
            }
        }
    }
}
