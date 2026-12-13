<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JadwalUmum extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'jadwal_umum';

    protected $primaryKey = 'id_jadwal_umum';

    /**
     * fillable
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_jadwal_umum',
        'id_instruktur',
        'id_kelas',
        'jam',
        'hari',
    ];
}
