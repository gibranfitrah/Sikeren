<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PetugasLayanan extends Model
{
    protected $table = 'petugas_layanans';

    protected $fillable = [
        'user_id',
        'niplama',
        'nipbaru',
        'nama',
        'panggilan',
        'image_path',
        'jabatan',
        'grup',
        'kategori_petugas',
        'kelompok',
        'urutan',
        'is_aktif',
        'catatan',
        'no_wa',
    ];

    protected $casts = [
        'is_aktif' => 'boolean',
        'kelompok' => 'integer',
        'urutan'   => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeGrup($query, string $grup)
    {
        return $query->where('grup', $grup);
    }

    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }

    public function scopeFrontliner($query)
    {
        return $query->where('kategori_petugas', 'frontliner');
    }

    public function scopePetugasOnly($query)
    {
        return $query->where('kategori_petugas', '!=', 'frontliner');
    }

    public function isFrontliner(): bool
    {
        return strtolower($this->kategori_petugas ?? '') === 'frontliner';
    }
}
