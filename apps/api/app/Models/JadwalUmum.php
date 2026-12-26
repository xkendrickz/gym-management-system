<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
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

    /**
     * A class that starts strictly between these times overlaps one that
     * starts at $jam.
     *
     * @return array{0: string, 1: string}
     */
    public static function overlapRange(string $jam): array
    {
        $minutes = (int) config('gym.kelas.duration');
        $start = Carbon::parse($jam);

        return [
            $start->copy()->subMinutes($minutes)->format('H:i:s'),
            $start->copy()->addMinutes($minutes)->format('H:i:s'),
        ];
    }

    /**
     * Weekly slots whose time overlaps a class that starts at $jam.
     *
     * @param  Builder<JadwalUmum>  $query
     */
    public function scopeOverlapping(Builder $query, string $jam): void
    {
        [$after, $before] = self::overlapRange($jam);
        $query->where('jadwal_umum.jam', '>', $after)->where('jadwal_umum.jam', '<', $before);
    }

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
