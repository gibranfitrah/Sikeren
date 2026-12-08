<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SatpamEvaluasi extends Model
{
    protected $table = 'satpam_evaluasis';

    protected $fillable = [
        'jadwal_layanan_id',
        'petugas_id',
        'nama_satpam',
        'tanggal',
        'shift',
        'kategori',
        'skor',
        'catatan',
        'tindak_lanjut',
        'evaluator_id',
        'evaluator_nama',
    ];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'shift'   => 'integer',
        'skor'    => 'integer',
    ];

    public function jadwal()
    {
        return $this->belongsTo(JadwalLayanan::class, 'jadwal_layanan_id');
    }

    public function evaluator()
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }
}
