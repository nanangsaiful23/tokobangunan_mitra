<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengiriman extends Model
{
    protected $table = 'pengiriman';

    protected $guarded = [];

    protected $casts = ['tanggal' => 'datetime', 'diterima_at' => 'datetime'];

    public const STATUS = [
        'dijadwalkan' => 'Dijadwalkan',
        'dikirim' => 'Dalam perjalanan',
        'diterima' => 'Diterima',
    ];

    public function penjualan()
    {
        return $this->belongsTo(Penjualan::class);
    }

    public function kendaraan()
    {
        return $this->belongsTo(Kendaraan::class);
    }

    public function items()
    {
        return $this->hasMany(PengirimanItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->jenis === 'ambil' ? 'Diambil di toko' : (self::STATUS[$this->status] ?? $this->status);
    }
}
