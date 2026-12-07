<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TugasAntar extends Model
{
    protected $guarded = [];

    public function permintaan()
    {
        return $this->belongsTo(Permintaan::class);
    }
}
