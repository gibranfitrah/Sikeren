<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class JadwalLayanan extends Model
{
    protected $table = 'jadwal_layanans';

    protected $fillable = [
        'grup', 'tanggal', 'sesi', 'jam_mulai', 'jam_selesai',
        'user_id', 'pengganti_user_id', 'niplama', 'nama', 'pengganti_nama',
        'area_tugas', 'absen_masuk_at', 'absen_pulang_at', 'absen_catatan',
        'klaim_dibuka', 'status', 'sumber', 'keterangan',
    ];

    protected $casts = [
        'tanggal'         => 'date:Y-m-d',
        'sesi'            => 'integer',
        'klaim_dibuka'    => 'boolean',
        'absen_masuk_at'  => 'datetime',
        'absen_pulang_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pengganti()
    {
        return $this->belongsTo(User::class, 'pengganti_user_id');
    }

    public function scopeGrup($query, string $grup)
    {
        return $query->where('grup', $grup);
    }

    public function scopeBulan($query, int $tahun, int $bulan)
    {
        return $query->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan);
    }
}
