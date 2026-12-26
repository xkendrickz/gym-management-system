<?php

/*
| The rules the API uses, in Indonesian (NFR-USE-01). A rule missing here
| falls back to the English text of Laravel.
*/

return [

    'after'          => ':Attribute harus setelah :date.',
    'before'         => ':Attribute harus sebelum :date.',
    'date'           => ':Attribute bukan tanggal yang valid.',
    'date_format'    => 'Format :attribute tidak sesuai.',
    'email'          => ':Attribute bukan alamat email yang valid.',
    'enum'           => ':Attribute yang dipilih tidak valid.',
    'exists'         => ':Attribute yang dipilih tidak ditemukan.',
    'in'             => ':Attribute yang dipilih tidak valid.',
    'integer'        => ':Attribute harus berupa bilangan bulat.',
    'max'            => [
        'array'   => ':Attribute maksimal :max item.',
        'file'    => ':Attribute maksimal :max kilobyte.',
        'numeric' => ':Attribute maksimal :max.',
        'string'  => ':Attribute maksimal :max karakter.',
    ],
    'min'            => [
        'array'   => ':Attribute minimal :min item.',
        'file'    => ':Attribute minimal :min kilobyte.',
        'numeric' => ':Attribute minimal :min.',
        'string'  => ':Attribute minimal :min karakter.',
    ],
    'multiple_of'    => ':Attribute harus kelipatan :value.',
    'numeric'        => ':Attribute harus berupa angka.',
    'regex'          => 'Format :attribute tidak valid.',
    'required'       => ':Attribute wajib diisi.',
    'string'         => ':Attribute harus berupa teks.',

    // Clearer than the general text above
    'custom' => [
        'deposit' => [
            'multiple_of' => 'Jumlah deposit harus rupiah bulat, tanpa desimal.',
        ],
        'selesai_kelas' => [
            'after' => 'Jam selesai harus setelah jam mulai.',
        ],
        'tanggal_lahir' => [
            'after'  => 'Tahun lahir harus setelah 1900.',
            'before' => 'Tanggal lahir harus sebelum hari ini.',
        ],
        'tarif' => [
            'multiple_of' => 'Tarif harus rupiah bulat, tanpa desimal.',
        ],
        'telepon' => [
            'regex' => 'Nomor telepon hanya boleh berisi angka, spasi dan strip, minimal 6 angka.',
        ],
    ],

    // Field names as the forms label them
    'attributes' => [
        'days'                    => 'jumlah hari',
        'deposit'                 => 'jumlah deposit',
        'detail_izin'             => 'alasan izin',
        'hari'                    => 'hari',
        'id_instruktur'           => 'instruktur',
        'id_instruktur_pengganti' => 'instruktur pengganti',
        'id_jadwal_harian'        => 'jadwal kelas',
        'id_kelas'                => 'kelas',
        'id_member'               => 'member',
        'id_pegawai'              => 'pegawai',
        'id_role'                 => 'peran',
        'jam'                     => 'jam',
        'konfirmasi'              => 'keputusan',
        'mulai_kelas'             => 'jam mulai',
        'nama_instruktur'         => 'nama instruktur',
        'nama_kelas'              => 'nama kelas',
        'nama_member'             => 'nama member',
        'nama_pegawai'            => 'nama pegawai',
        'page'                    => 'halaman',
        'per_page'                => 'jumlah per halaman',
        'selesai_kelas'           => 'jam selesai',
        'slot_waktu'              => 'slot waktu',
        'tanggal'                 => 'tanggal',
        'tanggal_lahir'           => 'tanggal lahir',
        'telepon'                 => 'nomor telepon',
    ],

];
