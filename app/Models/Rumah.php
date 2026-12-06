<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rumah extends Model
{
    protected $guarded = [];
    public function galon()
    {
        return $this->hasOne(Galon::class);
    }
}
