<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarangSatuan extends Model
{
    protected $table = 'barang_satuan';

    protected $guarded = [];

    protected $casts = [
        'isi' => 'float',
        'harga_umum' => 'float',
        'harga_tukang' => 'float',
        'harga_proyek' => 'float',
        'harga_grosir' => 'float',
        'utama' => 'boolean',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function harga(string $kategori): float
    {
        return (float) ($this->{'harga_'.$kategori} ?? $this->harga_umum);
    }
}
