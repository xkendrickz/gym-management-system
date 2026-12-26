<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepositReguler extends Model
{
    use HasFactory;

    protected $table = 'deposit_reguler';

    protected $primaryKey = 'id_deposit_reguler';

    /** @var list<string> */
    protected $fillable = [
        'id_member',
        'id_pegawai',
        'no_struk',
        'tanggal',
        'deposit',
        'bonus',
        'total_deposit_reguler',
        'dibatalkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'deposit'               => 'float',
            'bonus'                 => 'float',
            'total_deposit_reguler' => 'float',
            'dibatalkan_pada'       => 'datetime',
        ];
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'id_member')->withTrashed();
    }

    /** @return BelongsTo<Pegawai, $this> */
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'id_pegawai')->withTrashed();
    }
}
