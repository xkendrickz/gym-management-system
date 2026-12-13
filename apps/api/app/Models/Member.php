<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\MemberStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Member extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $table = 'member';

    protected $primaryKey = 'id_member';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'nama_member',
        'alamat',
        'tanggal_lahir',
        'tanggal_daftar',
        'telepon',
        'email',
        'status',
        'sisa_deposit_reguler',
        'masa_aktif',
        'username',
        'password',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'status'               => MemberStatus::class,
            'sisa_deposit_reguler' => 'float',
            'tanggal_lahir'        => DateOnly::class,
            'tanggal_daftar'       => DateOnly::class,
            'masa_aktif'           => DateOnly::class,
        ];
    }

    /**
     * Emails are stored in lower case, so uniqueness ignores letter case.
     *
     * @return Attribute<string, string|null>
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn ($value) => $value === null ? null : mb_strtolower(trim($value)));
    }

    /** @return HasMany<BookingGym, $this> */
    public function bookingGym(): HasMany
    {
        return $this->hasMany(BookingGym::class, 'id_member');
    }

    /** @return HasMany<BookingKelas, $this> */
    public function bookingKelas(): HasMany
    {
        return $this->hasMany(BookingKelas::class, 'id_member');
    }

    /** @return HasMany<DepositKelas, $this> */
    public function pakets(): HasMany
    {
        return $this->hasMany(DepositKelas::class, 'id_member');
    }

    /** @return HasMany<Aktivasi, $this> */
    public function aktivasi(): HasMany
    {
        return $this->hasMany(Aktivasi::class, 'id_member');
    }

    /** @return HasMany<DepositReguler, $this> */
    public function depositReguler(): HasMany
    {
        return $this->hasMany(DepositReguler::class, 'id_member');
    }
}
