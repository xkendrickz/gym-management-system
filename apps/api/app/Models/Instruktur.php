<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Instruktur extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $table = 'instruktur';

    protected $primaryKey = 'id_instruktur';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'nama_instruktur',
        'tanggal_lahir',
        'username',
        'password',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => DateOnly::class,
        ];
    }

    /** @return HasMany<JadwalUmum, $this> */
    public function jadwalUmum(): HasMany
    {
        return $this->hasMany(JadwalUmum::class, 'id_instruktur');
    }

    /** @return HasMany<Izin, $this> */
    public function izin(): HasMany
    {
        return $this->hasMany(Izin::class, 'id_instruktur');
    }

    /** @return HasMany<PresensiInstruktur, $this> */
    public function presensi(): HasMany
    {
        return $this->hasMany(PresensiInstruktur::class, 'id_instruktur');
    }
}
