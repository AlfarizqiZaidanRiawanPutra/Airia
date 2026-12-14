<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Galon extends Model
{
    protected $guarded = [];
    public function rumah()
    {
        return $this->belongsTo(Rumah::class);
    }
}
