<?php

namespace App\Models;

use App\Enums\ClassBookingStatus;
use App\Enums\PaymentType;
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
    ];

    protected function casts(): array
    {
        return [
            'jenis'  => PaymentType::class,
            'status' => ClassBookingStatus::class,
            'harga'  => 'float',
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

    /** @return HasOne<PresensiKelas, $this> */
    public function presensi(): HasOne
    {
        return $this->hasOne(PresensiKelas::class, 'id_booking_kelas');
    }
}
