<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class JadwalUpacara extends Model
{
    protected $table = 'jadwal_upacaras';

    protected $fillable = [
        'tanggal',
        'nama_acara',
        'wilayah',
        'pembina_nama',
        'pembina_nip',
        'pembina_user_id',
        'pemimpin_nama',
        'pemimpin_nip',
        'pemimpin_user_id',
        'perwira_nama',
        'pembaca_uud_nama',
        'pembaca_doa_nama',
        'dirigen_nama',
        'mc_nama',
        'pengibar_1_nama',
        'pengibar_2_nama',
        'pengibar_3_nama',
        'status',
        'catatan',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];
}
