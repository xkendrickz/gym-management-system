<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class attendance, with the receipt values as they were when it was marked.
 */
class PresensiKelas extends Model
{
    use HasFactory;

    protected $table = 'presensi_kelas';

    protected $primaryKey = 'id_presensi_kelas';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'id_booking_kelas',
        'no_struk',
        'tanggal',
        'harga',
        'sisa_deposit_reguler',
        'sisa_paket',
        'berlaku_sampai',
        'id_pegawai',
    ];

    protected function casts(): array
    {
        return [
            'harga'                => 'float',
            'sisa_deposit_reguler' => 'float',
            'sisa_paket'           => 'integer',
            'berlaku_sampai'       => DateOnly::class,
        ];
    }

    /** @return BelongsTo<BookingKelas, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(BookingKelas::class, 'id_booking_kelas');
    }

    /** @return BelongsTo<Pegawai, $this> the MO who recorded it, null when the instructor did */
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'id_pegawai')->withTrashed();
    }
}
