<?php

namespace App\Models;

use App\Enums\ClassBookingStatus;
use App\Enums\PaymentType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BookingKelas extends Model
{
    use HasFactory;

    protected $table = 'booking_kelas';

    protected $primaryKey = 'id_booking_kelas';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'id_member',
        'id_jadwal_harian',
        'no_booking',
        'jenis',
        'status',
        'id_deposit_paket',
        'harga',
        'dibooking_pada',
        'id_pegawai',
    ];

    protected function casts(): array
    {
        return [
            'jenis'  => PaymentType::class,
            'status' => ClassBookingStatus::class,
            'harga'  => 'float',
            'dibooking_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'id_member')->withTrashed();
    }

    /** @return BelongsTo<JadwalHarian, $this> */
    public function jadwalHarian(): BelongsTo
    {
        return $this->belongsTo(JadwalHarian::class, 'id_jadwal_harian');
    }

    /** @return BelongsTo<DepositKelas, $this> the package that paid for it */
    public function paket(): BelongsTo
    {
        return $this->belongsTo(DepositKelas::class, 'id_deposit_paket');
    }

    /**
     * The moment until which it can be cancelled: the start of the class day
     * (H-1), or a few minutes after it was made when that is later, but never
     * after the class starts (BR-14). Load jadwalHarian first.
     */
    public function cancellableUntil(): Carbon
    {
        $session = $this->jadwalHarian;
        $grace = $this->dibooking_pada === null
            ? null
            : Carbon::parse($this->dibooking_pada)->addMinutes((int) config('gym.booking.cancel_grace_minutes'))->min($session->startsAt());

        return $session->hari->copy()->startOfDay()->max($grace ?? $session->hari);
    }

    /** @return HasOne<PresensiKelas, $this> */
    public function presensi(): HasOne
    {
        return $this->hasOne(PresensiKelas::class, 'id_booking_kelas');
    }
}
