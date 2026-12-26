<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A class package (deposit_paket): sessions of one class, valid until a date.
 */
class DepositKelas extends Model
{
    use HasFactory;

    protected $table = 'deposit_paket';

    protected $primaryKey = 'id_deposit_paket';

    /** @var list<string> */
    protected $fillable = [
        'id_member',
        'id_pegawai',
        'id_kelas',
        'no_struk',
        'harga',
        'tanggal',
        'deposit',
        'jumlah_deposit_paket',
        'berlaku_sampai',
        'dibatalkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'harga'                => 'float',
            'deposit'              => 'integer',
            'jumlah_deposit_paket' => 'integer',
            'berlaku_sampai'       => DateOnly::class,
            'dibatalkan_pada'      => 'datetime',
        ];
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'id_member')->withTrashed();
    }

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'id_kelas')->withTrashed();
    }

    /** @return BelongsTo<Pegawai, $this> */
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'id_pegawai')->withTrashed();
    }

    /** @return HasMany<BookingKelas, $this> the bookings paid with this package */
    public function bookings(): HasMany
    {
        return $this->hasMany(BookingKelas::class, 'id_deposit_paket');
    }

    /**
     * Packages with sessions left that are valid on a date (today by
     * default), without voided ones.
     *
     * @param  Builder<DepositKelas>  $query
     */
    public function scopeUsable(Builder $query, ?string $onDate = null): void
    {
        $query->whereNull('deposit_paket.dibatalkan_pada')
            ->where('deposit_paket.jumlah_deposit_paket', '>', 0)
            ->where('deposit_paket.berlaku_sampai', '>=', $onDate ?? now()->toDateString());
    }
}
