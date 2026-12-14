<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permintaan extends Model
{
    protected $guarded = [];

    protected $casts = [
        'waktu_masuk' => 'datetime',
        'waktu_selesai' => 'datetime',
    ];

    public function galon()
    {
        return $this->belongsTo(Galon::class);
    }
}