<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembelianItem extends Model
{
    protected $table = 'pembelian_item';

    protected $guarded = [];

    protected $casts = ['isi' => 'float', 'qty' => 'float', 'harga' => 'float', 'subtotal' => 'float'];

    public function pembelian()
    {
        return $this->belongsTo(Pembelian::class);
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }
}
