<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\SessionStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A daily session, generated from a weekly slot. It keeps its own class,
 * instructor and time, so editing the slot later does not move it.
 *
 * @property-read int|null $jumlah_booking members booked, where the query counts them
 * @property-read int|null $terisi places taken, where the query counts them
 * @property-read int|null $jumlah_peserta participants to list, where the query counts them
 * @property-read int|null $jumlah_hadir members marked present, where the query counts them
 */
class JadwalHarian extends Model
{
    use HasFactory;

    protected $table = 'jadwal_harian';

    protected $primaryKey = 'id_jadwal_harian';

    /** @var list<string> */
    protected $fillable = [
        'id_jadwal_umum',
        'hari',
        'status',
        'id_instruktur_pengganti',
        'id_kelas',
        'id_instruktur',
        'jam',
    ];

    protected function casts(): array
    {
        return [
            'hari'   => DateOnly::class,
            'status' => SessionStatus::class,
        ];
    }

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'id_kelas')->withTrashed();
    }

    /** @return BelongsTo<Instruktur, $this> the scheduled instructor */
    public function instruktur(): BelongsTo
    {
        return $this->belongsTo(Instruktur::class, 'id_instruktur')->withTrashed();
    }

    /** @return BelongsTo<Instruktur, $this> */
    public function pengganti(): BelongsTo
    {
        return $this->belongsTo(Instruktur::class, 'id_instruktur_pengganti')->withTrashed();
    }

    /** @return BelongsTo<JadwalUmum, $this> */
    public function jadwalUmum(): BelongsTo
    {
        return $this->belongsTo(JadwalUmum::class, 'id_jadwal_umum')->withTrashed();
    }

    /** @return HasMany<BookingKelas, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(BookingKelas::class, 'id_jadwal_harian');
    }

    /** @return HasMany<Izin, $this> */
    public function izin(): HasMany
    {
        return $this->hasMany(Izin::class, 'id_jadwal_harian');
    }

    /** @return HasOne<PresensiInstruktur, $this> */
    public function presensiInstruktur(): HasOne
    {
        return $this->hasOne(PresensiInstruktur::class, 'id_jadwal_harian');
    }

    /**
     * The id of the instructor who teaches: the substitute when Digantikan.
     */
    public function teacherId(): int
    {
        return $this->status === SessionStatus::Digantikan && $this->id_instruktur_pengganti
            ? (int) $this->id_instruktur_pengganti
            : (int) $this->id_instruktur;
    }

    /**
     * The instructor who teaches. Load instruktur and pengganti first.
     */
    public function teacher(): ?Instruktur
    {
        return $this->status === SessionStatus::Digantikan && $this->id_instruktur_pengganti
            ? $this->pengganti
            : $this->instruktur;
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->hari->toDateString() . ' ' . $this->jam);
    }

    public function isToday(): bool
    {
        return $this->hari->isSameDay(Carbon::today());
    }

    /**
     * When it should be over.
     */
    public function endsAt(): Carbon
    {
        return $this->startsAt()->addMinutes((int) config('gym.kelas.duration'));
    }

    /**
     * When the instructor can start it with one tap.
     */
    public function startOpensAt(): Carbon
    {
        return $this->startsAt()->subMinutes((int) config('gym.presensi.mulai_awal_menit'));
    }

    /**
     * Whether the MO may still record its attendance: from the class day to
     * gym.presensi.susulan_hari days after it (BR-29).
     */
    public function attendanceOpen(): bool
    {
        $today = Carbon::today();

        return $this->hari->between($today->copy()->subDays((int) config('gym.presensi.susulan_hari')), $today);
    }

    /**
     * The relations the teacher and the class name need.
     *
     * @param  Builder<JadwalHarian>  $query
     */
    public function scopeWithDetails(Builder $query): void
    {
        $query->with(['kelas', 'instruktur', 'pengganti']);
    }

    /**
     * Sessions taught by an instructor: their own unless substituted, and
     * those where they are the substitute.
     *
     * @param  Builder<JadwalHarian>  $query
     */
    public function scopeTaughtBy(Builder $query, int $idInstruktur): void
    {
        $query->where(function (Builder $q) use ($idInstruktur) {
            $q->where(fn (Builder $own) => $own
                ->where('jadwal_harian.id_instruktur', $idInstruktur)
                ->where(fn (Builder $s) => $s
                    ->where('jadwal_harian.status', '!=', SessionStatus::Digantikan->value)
                    ->orWhereNull('jadwal_harian.id_instruktur_pengganti')))
                ->orWhere(fn (Builder $sub) => $sub
                    ->where('jadwal_harian.id_instruktur_pengganti', $idInstruktur)
                    ->where('jadwal_harian.status', SessionStatus::Digantikan->value));
        });
    }

    /**
     * Sessions that take place (not Libur).
     *
     * @param  Builder<JadwalHarian>  $query
     */
    public function scopeTakingPlace(Builder $query): void
    {
        $query->where('jadwal_harian.status', '!=', SessionStatus::Libur->value);
    }

    /**
     * Sessions whose time overlaps a class that starts at $jam.
     *
     * @param  Builder<JadwalHarian>  $query
     */
    public function scopeOverlapping(Builder $query, string $jam): void
    {
        [$after, $before] = JadwalUmum::overlapRange($jam);
        $query->where('jadwal_harian.jam', '>', $after)->where('jadwal_harian.jam', '<', $before);
    }

    /**
     * @param  Builder<JadwalHarian>  $query
     */
    public function scopeOnDate(Builder $query, Carbon|string $date): void
    {
        $query->whereDate('jadwal_harian.hari', Carbon::parse($date)->toDateString());
    }
}
