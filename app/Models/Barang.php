<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    protected $table = 'barang';

    protected $guarded = [];

    protected $casts = [
        'stok' => 'float',
        'stok_minimum' => 'float',
        'harga_pokok' => 'float',
        'aktif' => 'boolean',
        'cek_harian' => 'boolean',
    ];

    public function kategori()
    {
        return $this->belongsTo(KategoriBarang::class, 'kategori_barang_id');
    }

    public function satuan()
    {
        return $this->hasMany(BarangSatuan::class)->orderBy('isi');
    }

    public function mutasi()
    {
        return $this->hasMany(MutasiStok::class);
    }

    /** Tambah kolom "dipesan": qty (satuan dasar) yang sudah terjual tapi belum keluar gudang. */
    public function scopeWithDipesan(Builder $q): Builder
    {
        if (is_null($q->getQuery()->columns)) {
            $q->select('barang.*');
        }

        return $q->addSelect(['dipesan' => PenjualanItem::query()
            ->selectRaw('coalesce(sum((penjualan_item.qty - penjualan_item.qty_keluar) * penjualan_item.isi), 0)')
            ->join('penjualan', 'penjualan.id', '=', 'penjualan_item.penjualan_id')
            ->whereColumn('penjualan_item.barang_id', 'barang.id')
            ->where('penjualan.jenis', 'penjualan')
            ->whereNull('penjualan.batal_at'),
        ]);
    }

    public function getDipesanQtyAttribute(): float
    {
        if (array_key_exists('dipesan', $this->attributes)) {
            return (float) $this->attributes['dipesan'];
        }

        return (float) static::query()->withDipesan()->whereKey($this->id)->value('dipesan');
    }

    public function getTersediaAttribute(): float
    {
        return $this->stok - $this->dipesan_qty;
    }

    public function getMenipisAttribute(): bool
    {
        return $this->stok <= $this->stok_minimum;
    }

    /** 175 meter => "175 m (3 roll + 25 m)" bila ada satuan lebih besar. */
    public function uraiStok(?float $jumlah = null): string
    {
        $jumlah ??= $this->stok;
        $teks = qty($jumlah).' '.$this->satuan_dasar;
        $besar = $this->relationLoaded('satuan') ? $this->satuan : $this->satuan()->get();
        $besar = $besar->filter(fn ($s) => $s->isi > 1 && floor($s->isi) == $s->isi)->sortByDesc('isi')->first();
        if ($besar && $jumlah >= $besar->isi) {
            $n = floor($jumlah / $besar->isi);
            $sisa = $jumlah - $n * $besar->isi;
            $teks .= ' ('.qty($n).' '.$besar->nama.($sisa > 0.0005 ? ' + '.qty($sisa).' '.$this->satuan_dasar : '').')';
        }

        return $teks;
    }
}
