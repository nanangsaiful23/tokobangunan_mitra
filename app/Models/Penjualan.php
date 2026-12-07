<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Penjualan extends Model
{
    protected $table = 'penjualan';

    protected $guarded = [];

    protected $casts = [
        'tanggal' => 'datetime',
        'jatuh_tempo' => 'date',
        'berlaku_sampai' => 'date',
        'komisi_dibayar_at' => 'datetime',
        'batal_at' => 'datetime',
        'subtotal' => 'float',
        'diskon' => 'float',
        'ongkir' => 'float',
        'total' => 'float',
        'dibayar' => 'float',
        'komisi' => 'float',
        'persen_komisi' => 'float',
    ];

    public const CARA_AMBIL = [
        'ambil' => 'Diambil langsung',
        'kirim' => 'Dikirim',
        'titip' => 'Titip (diambil bertahap)',
    ];

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function proyek()
    {
        return $this->belongsTo(Proyek::class);
    }

    public function tukang()
    {
        return $this->belongsTo(Pelanggan::class, 'tukang_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(PenjualanItem::class);
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class)->orderBy('tanggal');
    }

    public function giro()
    {
        return $this->hasMany(Giro::class);
    }

    public function pengiriman()
    {
        return $this->hasMany(Pengiriman::class)->orderBy('tanggal');
    }

    /** Penjualan sah: bukan penawaran dan tidak dibatalkan. */
    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('penjualan.jenis', 'penjualan')->whereNull('penjualan.batal_at');
    }

    public function scopeBelumLunas(Builder $q): Builder
    {
        return $q->aktif()->whereColumn('penjualan.dibayar', '<', 'penjualan.total');
    }

    public function scopeWithStatusKirim(Builder $q): Builder
    {
        return $q->withSum('items as qty_total', 'qty')->withSum('items as qty_keluar_total', 'qty_keluar');
    }

    public function getNamaPelangganAttribute(): string
    {
        return $this->pelanggan?->nama ?? 'Pelanggan Umum';
    }

    public function getSisaAttribute(): float
    {
        return max(0, round($this->total - $this->dibayar, 2));
    }

    public function getIsPenawaranAttribute(): bool
    {
        return $this->jenis === 'penawaran';
    }

    public function getIsBatalAttribute(): bool
    {
        return $this->batal_at !== null;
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

    /** selesai | sebagian | belum */
    public function getStatusKirimAttribute(): string
    {
        if (array_key_exists('qty_total', $this->attributes)) {
            $total = (float) $this->attributes['qty_total'];
            $keluar = (float) $this->attributes['qty_keluar_total'];
        } else {
            $total = (float) $this->items->sum('qty');
            $keluar = (float) $this->items->sum('qty_keluar');
        }
        if ($keluar >= $total - 0.0005) {
            return 'selesai';
        }

        return $keluar > 0 ? 'sebagian' : 'belum';
    }

    public function hitungUlangDibayar(): void
    {
        $this->dibayar = (float) $this->pembayaran()->sum('jumlah');
        $this->save();
    }
}
