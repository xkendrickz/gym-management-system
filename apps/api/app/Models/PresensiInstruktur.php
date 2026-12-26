<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * When a session started and ended, and who taught it. selesai_kelas is null
 * while the class is running.
 */
class PresensiInstruktur extends Model
{
    use HasFactory;

    protected $table = 'presensi_instruktur';

    protected $primaryKey = 'id_presensi_instruktur';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'id_jadwal_harian',
        'mulai_kelas',
        'selesai_kelas',
        'id_instruktur',
        'terlambat_menit',
        'id_pegawai',
        'dicatat_pada',
    ];

    protected function casts(): array
    {
        return [
            'terlambat_menit' => 'integer',
            'dicatat_pada'    => 'datetime',
        ];
    }

    /** @return BelongsTo<JadwalHarian, $this> */
    public function jadwalHarian(): BelongsTo
    {
        return $this->belongsTo(JadwalHarian::class, 'id_jadwal_harian');
    }

    /** @return BelongsTo<Instruktur, $this> */
    public function instruktur(): BelongsTo
    {
        return $this->belongsTo(Instruktur::class, 'id_instruktur')->withTrashed();
    }

    /** @return BelongsTo<Pegawai, $this> the staff member who recorded it */
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'id_pegawai')->withTrashed();
    }
}
