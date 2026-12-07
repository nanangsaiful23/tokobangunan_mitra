<?php

namespace App\Http\Controllers;

use App\Models\KategoriBarang;
use App\Models\Pembelian;
use App\Models\Supplier;
use App\Services\PembelianService;
use App\Services\PenjualanService;
use Illuminate\Http\Request;

class PembelianController extends Controller
{
    public function index(Request $request)
    {
        $q = Pembelian::with('supplier')->withCount('items');
        if ($s = $request->integer('supplier')) {
            $q->where('supplier_id', $s);
        }
        match ($request->get('bayar')) {
            'belum' => $q->belumLunas(),
            'lunas' => $q->whereColumn('dibayar', '>=', 'total'),
            default => null,
        };
        $hutang = Pembelian::belumLunas();

        return view('pembelian.index', [
            'judul' => 'Pembelian & Hutang Supplier',
            'data' => $q->latest('tanggal')->latest('id')->paginate(25)->withQueryString(),
            'supplier' => Supplier::orderBy('nama')->get(),
            'hutang' => (clone $hutang)->selectRaw('coalesce(sum(total - dibayar),0) as s, count(*) as n')->first(),
            'jatuhTempo7' => (clone $hutang)->where('jatuh_tempo', '<=', today()->addDays(7))->selectRaw('coalesce(sum(total - dibayar),0) as s, count(*) as n')->first(),
            'bulanIni' => Pembelian::where('tanggal', '>=', today()->startOfMonth())->sum('total'),
        ]);
    }

    public function create()
    {
        return view('pembelian.create', [
            'judul' => 'Pembelian baru (barang masuk)',
            'data' => [
                'barang' => PenjualanService::katalog(),
                'kategori' => KategoriBarang::orderBy('urutan')->get(['id', 'nama']),
                'url' => route('pembelian.store'),
            ],
            'supplier' => Supplier::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $p = PembelianService::simpan($request->all(), $request->user());
        session()->flash('sukses', "Pembelian {$p->nomor} tersimpan. Stok bertambah dan harga pokok diperbarui.");

        return response()->json(['url' => route('pembelian.show', $p)]);
    }

    public function show(Pembelian $pembelian)
    {
        return view('pembelian.show', [
            'judul' => 'Pembelian '.$pembelian->nomor,
            'p' => $pembelian->load(['supplier', 'items.barang', 'pembayaran', 'user']),
        ]);
    }

    public function bayar(Request $request, Pembelian $pembelian)
    {
        PembelianService::bayar($pembelian, $request->all(), $request->user());

        return back()->with('sukses', 'Pembayaran hutang tercatat.');
    }
}
