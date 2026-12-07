<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\KategoriBarang;
use App\Models\MutasiStok;
use Illuminate\Http\Request;

class StokController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'menipis');
        $barang = Barang::with(['satuan', 'kategori'])->withDipesan()->where('aktif', true)->get();

        return view('stok.index', [
            'judul' => 'Stok & Kartu Stok',
            'tab' => $tab,
            'nilai' => $barang->sum(fn ($b) => $b->stok * $b->harga_pokok),
            'menipis' => $barang->filter(fn ($b) => $b->stok <= $b->stok_minimum)->sortBy(fn ($b) => $b->stok_minimum > 0 ? $b->stok / $b->stok_minimum : 0),
            'perKategori' => KategoriBarang::orderBy('urutan')->get()->map(fn ($k) => (object) [
                'nama' => $k->nama,
                'jenis' => $barang->where('kategori_barang_id', $k->id)->count(),
                'nilai' => $barang->where('kategori_barang_id', $k->id)->sum(fn ($b) => $b->stok * $b->harga_pokok),
            ]),
            'dipesan' => $barang->filter(fn ($b) => (float) $b->dipesan > 0)->sortByDesc(fn ($b) => $b->dipesan * $b->harga_pokok),
            'mutasi' => $tab === 'mutasi'
                ? MutasiStok::with(['barang', 'user'])
                    ->when($request->get('jenis'), fn ($q, $j) => $q->where('jenis', $j))
                    ->latest('tanggal')->latest('id')->paginate(40)->withQueryString()
                : null,
        ]);
    }
}
