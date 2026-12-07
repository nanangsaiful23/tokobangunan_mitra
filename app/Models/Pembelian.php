<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Pembelian extends Model
{
    protected $table = 'pembelian';

    protected $guarded = [];

    protected $casts = [
        'tanggal' => 'date',
        'jatuh_tempo' => 'date',
        'subtotal' => 'float',
        'diskon' => 'float',
        'ongkos_angkut' => 'float',
        'total' => 'float',
        'dibayar' => 'float',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(PembelianItem::class);
    }

    public function pembayaran()
    {
        return $this->hasMany(PembayaranHutang::class)->orderBy('tanggal');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeBelumLunas(Builder $q): Builder
    {
        return $q->whereColumn('dibayar', '<', 'total');
    }

    public function getSisaAttribute(): float
    {
        return max(0, round($this->total - $this->dibayar, 2));
    }

    public function getStatusBayarAttribute(): string
    {
        if ($this->sisa <= 0) {
            return 'lunas';
        }

        return $this->dibayar > 0 ? 'sebagian' : 'belum';
    }

    public function getTerlambatAttribute(): bool
    {
        return $this->sisa > 0 && $this->jatuh_tempo && $this->jatuh_tempo->lt(today());
    }
}
