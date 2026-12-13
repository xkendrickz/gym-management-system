<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A weekly slot: a class, its instructor, a weekday and a time.
 */
class JadwalUmum extends Model
{
    use HasFactory, SoftDeletes;

    public const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    protected $table = 'jadwal_umum';

    protected $primaryKey = 'id_jadwal_umum';

    /** @var list<string> */
    protected $fillable = [
        'id_instruktur',
        'id_kelas',
        'jam',
        'hari',
    ];

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'id_kelas')->withTrashed();
    }

    /** @return BelongsTo<Instruktur, $this> */
    public function instruktur(): BelongsTo
    {
        return $this->belongsTo(Instruktur::class, 'id_instruktur')->withTrashed();
    }

    /** @return HasMany<JadwalHarian, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(JadwalHarian::class, 'id_jadwal_umum');
    }
}
