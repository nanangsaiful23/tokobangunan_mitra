<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kendaraan extends Model
{
    protected $table = 'kendaraan';

    protected $guarded = [];

    public function getLabelAttribute(): string
    {
        return $this->nama.' · '.$this->nopol;
    }
}
