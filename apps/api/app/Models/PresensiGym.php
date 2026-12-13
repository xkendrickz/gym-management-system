<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PresensiGym extends Model
{
    use HasFactory;

    protected $table = 'presensi_gym';

    protected $primaryKey = 'id_presensi_gym';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'id_booking_gym',
        'no_struk',
        'tanggal',
        'id_pegawai',
    ];

    /** @return BelongsTo<BookingGym, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(BookingGym::class, 'id_booking_gym');
    }
}
