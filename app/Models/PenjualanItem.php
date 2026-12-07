<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenjualanItem extends Model
{
    protected $table = 'penjualan_item';

    protected $guarded = [];

    protected $casts = [
        'isi' => 'float',
        'qty' => 'float',
        'harga' => 'float',
        'harga_normal' => 'float',
        'subtotal' => 'float',
        'hpp' => 'float',
        'qty_keluar' => 'float',
    ];

    public function penjualan()
    {
        return $this->belongsTo(Penjualan::class);
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function getSisaKeluarAttribute(): float
    {
        return max(0, round($this->qty - $this->qty_keluar, 3));
    }

    public function getDinegoAttribute(): bool
    {
        return $this->harga < $this->harga_normal - 0.5;
    }
}
