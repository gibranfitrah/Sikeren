<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class presensi extends Model
{
    //
    public $timestamps = false;
   
    protected $fillable = [
        'niplama', 'status', 'id_kegiatan', 'jenis_presensi', 'ket_dinas', 'created_at'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'niplama', 'niplama');
    }

    public function task()
    {
        return $this->belongsTo(Task::class, 'id_kegiatan', 'id');
    }

    
}
