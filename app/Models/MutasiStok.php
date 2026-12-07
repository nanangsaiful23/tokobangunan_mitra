<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';

    protected $guarded = [];

    protected $casts = ['tanggal' => 'datetime', 'qty' => 'float', 'stok_akhir' => 'float'];

    public const JENIS = [
        'saldo_awal' => 'Saldo awal',
        'masuk' => 'Masuk',
        'keluar' => 'Keluar',
        'penyesuaian' => 'Penyesuaian',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
