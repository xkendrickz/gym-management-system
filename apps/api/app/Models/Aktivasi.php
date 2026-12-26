<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Aktivasi extends Model
{
    use HasFactory;

    protected $table = 'aktivasi';

    protected $primaryKey = 'id_aktivasi';

    /** @var list<string> */
    protected $fillable = [
        'id_member',
        'id_pegawai',
        'no_struk',
        'tanggal_aktivasi',
        'harga',
        'masa_aktif',
        'dibatalkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'harga'      => 'float',
            'masa_aktif' => DateOnly::class,
            'dibatalkan_pada' => 'datetime',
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
