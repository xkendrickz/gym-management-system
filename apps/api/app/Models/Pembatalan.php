<?php

namespace App\Models;

use App\Enums\TransactionType;
use App\Enums\VoidStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A kasir's request to void a transaction, and the MO's decision.
 *
 * @property-read Aktivasi|DepositReguler|DepositKelas $transaksi
 */
class Pembatalan extends Model
{
    protected $table = 'pembatalan';

    protected $primaryKey = 'id_pembatalan';

    /** @var list<string> */
    protected $fillable = [
        'jenis',
        'id_transaksi',
        'alasan',
        'status',
        'requested_by',
        'decided_by',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'jenis'      => TransactionType::class,
            'status'     => VoidStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    /** @return MorphTo<Model, $this> the activation, top-up or package */
    public function transaksi(): MorphTo
    {
        return $this->morphTo('transaksi', 'jenis', 'id_transaksi');
    }

    /** @return BelongsTo<Pegawai, $this> the kasir who asked */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'requested_by')->withTrashed();
    }

    /** @return BelongsTo<Pegawai, $this> the MO who decided */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'decided_by')->withTrashed();
    }
}
