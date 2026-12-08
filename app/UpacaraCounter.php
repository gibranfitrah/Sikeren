<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class UpacaraCounter extends Model
{
    protected $table = 'upacara_counters';

    protected $fillable = [
        'user_id',
        'niplama',
        'nama',
        'wilayah',
        'tahun',
        'bulan',
        'peran',
        'jumlah_tugas',
    ];
}
