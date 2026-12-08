<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class HariBesar extends Model
{
    protected $table = 'hari_besars';

    protected $fillable = [
        'nama_peringatan',
        'tanggal_format',
        'is_recurring_monthly',
        'jenis_pakaian',
        'logo',
        'keterangan',
        'is_aktif',
    ];

    protected $casts = [
        'is_aktif'             => 'boolean',
        'is_recurring_monthly' => 'boolean',
    ];

    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }
}
