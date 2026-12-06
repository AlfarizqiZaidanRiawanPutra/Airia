<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permintaan extends Model
{
    protected $guarded = [];
    public function galon()
    {
        return $this->belongsTo(Galon::class);
    }
}
