<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JadwalHarian extends Model
{
    use HasFactory;

    protected $table = 'jadwal_harian';

    protected $primaryKey = 'id_jadwal_harian';

    /**
     * fillable
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_jadwal_harian',
        'id_jadwal_umum',
        'hari',
        'status',
        'id_instruktur_pengganti',
        'id_kelas',
        'id_instruktur',
        'jam',
    ];
}
