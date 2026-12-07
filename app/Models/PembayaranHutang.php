<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembayaranHutang extends Model
{
    protected $table = 'pembayaran_hutang';

    protected $guarded = [];

    protected $casts = ['tanggal' => 'date', 'jumlah' => 'float'];

    public function pembelian()
    {
        return $this->belongsTo(Pembelian::class);
    }
}
