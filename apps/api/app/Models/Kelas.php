<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kelas extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kelas';

    protected $primaryKey = 'id_kelas';

    /** @var list<string> */
    protected $fillable = [
        'nama_kelas',
        'tarif',
    ];

    protected function casts(): array
    {
        return [
            'tarif' => 'float',
        ];
    }

    /** @return HasMany<JadwalUmum, $this> */
    public function jadwalUmum(): HasMany
    {
        return $this->hasMany(JadwalUmum::class, 'id_kelas');
    }
}
