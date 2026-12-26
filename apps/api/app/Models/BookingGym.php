<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\GymBookingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BookingGym extends Model
{
    use HasFactory;

    protected $table = 'booking_gym';

    protected $primaryKey = 'id_booking_gym';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'id_member',
        'tanggal',
        'slot_waktu',
        'status',
        'id_pegawai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => DateOnly::class,
            'status'  => GymBookingStatus::class,
        ];
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'id_member')->withTrashed();
    }

    /** @return HasOne<PresensiGym, $this> */
    public function presensi(): HasOne
    {
        return $this->hasOne(PresensiGym::class, 'id_booking_gym');
    }
}
