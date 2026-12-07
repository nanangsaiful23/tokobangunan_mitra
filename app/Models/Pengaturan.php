<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $guarded = [];

    protected $casts = ['persen_komisi' => 'float', 'batas_nego_persen' => 'float'];

    public static function aktif(): self
    {
        return static::query()->first() ?? new static([
            'nama_toko' => config('app.name'),
            'persen_komisi' => 2,
            'batas_nego_persen' => 5,
        ]);
    }
}
