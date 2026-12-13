<?php

namespace App\Models;

use App\Enums\LeaveStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An instructor's leave request for one session.
 */
class Izin extends Model
{
    use HasFactory;

    protected $table = 'izin';

    protected $primaryKey = 'id_izin';

    /** @var list<string> */
    protected $fillable = [
        'id_instruktur',
        'id_jadwal_harian',
        'detail_izin',
        'tanggal_izin',
        'konfirmasi',
        'decided_by',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'konfirmasi' => LeaveStatus::class,
        ];
    }

    /** @return BelongsTo<Instruktur, $this> */
    public function instruktur(): BelongsTo
    {
        return $this->belongsTo(Instruktur::class, 'id_instruktur')->withTrashed();
    }

    /** @return BelongsTo<JadwalHarian, $this> */
    public function jadwalHarian(): BelongsTo
    {
        return $this->belongsTo(JadwalHarian::class, 'id_jadwal_harian');
    }

    /** @return BelongsTo<Pegawai, $this> the MO who decided */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'decided_by')->withTrashed();
    }
}
