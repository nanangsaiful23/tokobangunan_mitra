<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Pelanggan extends Model
{
    protected $table = 'pelanggan';

    protected $guarded = [];

    protected $casts = ['limit_kredit' => 'float'];

    public const KATEGORI = [
        'umum' => 'Eceran',
        'tukang' => 'Tukang',
        'proyek' => 'Proyek / Kontraktor',
        'grosir' => 'Grosir / Toko',
    ];

    public function proyek()
    {
        return $this->hasMany(Proyek::class);
    }

    public function penjualan()
    {
        return $this->hasMany(Penjualan::class);
    }

    public function getKategoriLabelAttribute(): string
    {
        return self::KATEGORI[$this->kategori] ?? $this->kategori;
    }

    /** Tambah kolom "piutang" = total sisa tagihan yang belum dibayar. */
    public function scopeWithPiutang(Builder $q): Builder
    {
        if (is_null($q->getQuery()->columns)) {
            $q->select('pelanggan.*');
        }

        return $q->addSelect(['piutang' => Penjualan::query()
            ->selectRaw('coalesce(sum(penjualan.total - penjualan.dibayar), 0)')
            ->whereColumn('penjualan.pelanggan_id', 'pelanggan.id')
            ->aktif(),
        ]);
    }

    public function getPiutangSaatIniAttribute(): float
    {
        if (array_key_exists('piutang', $this->attributes)) {
            return (float) $this->attributes['piutang'];
        }

        return (float) $this->penjualan()->aktif()->selectRaw('coalesce(sum(total - dibayar),0) as s')->value('s');
    }
}
