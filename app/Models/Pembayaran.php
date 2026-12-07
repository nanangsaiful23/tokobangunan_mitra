<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $guarded = [];

    protected $casts = ['tanggal' => 'datetime', 'jumlah' => 'float'];

    public const METODE = [
        'tunai' => 'Tunai',
        'transfer' => 'Transfer',
        'qris' => 'QRIS',
        'giro' => 'Giro',
    ];

    public function penjualan()
    {
        return $this->belongsTo(Penjualan::class);
    }

    public function giro()
    {
        return $this->belongsTo(Giro::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
