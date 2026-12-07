<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Giro extends Model
{
    protected $table = 'giro';

    protected $guarded = [];

    protected $casts = [
        'tanggal_terima' => 'date',
        'jatuh_tempo' => 'date',
        'tanggal_proses' => 'date',
        'nominal' => 'float',
    ];

    public const STATUS = [
        'menunggu' => 'Menunggu jatuh tempo',
        'cair' => 'Cair',
        'ditolak' => 'Ditolak',
    ];

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function penjualan()
    {
        return $this->belongsTo(Penjualan::class);
    }
}
