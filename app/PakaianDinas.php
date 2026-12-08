<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PakaianDinas extends Model
{
    protected $table = 'pakaian_dinas';

    protected $fillable = [
        'hari_kode',
        'nama_hari',
        'kategori',
        'atasan',
        'bawahan',
        'deskripsi',
        'logo',
        'color_hex',
        'badge_class',
        'is_aktif',
    ];

    protected $casts = [
        'is_aktif'  => 'boolean',
        'hari_kode' => 'integer',
    ];

    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }

    public function scopeHarian($query)
    {
        return $query->where('kategori', 'harian');
    }
}
