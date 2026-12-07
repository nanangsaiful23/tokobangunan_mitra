<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Penjualan;
use App\Models\PenjualanItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class LaporanController extends Controller
{
    private function periode(Request $request): array
    {
        $dari = $request->date('dari') ?? today()->startOfMonth();
        $sampai = $request->date('sampai') ?? today();

        return [$dari->startOfDay(), $sampai->endOfDay()];
    }

    private function item(Carbon $dari, Carbon $sampai)
    {
        return PenjualanItem::query()
            ->join('penjualan', 'penjualan.id', '=', 'penjualan_item.penjualan_id')
            ->join('barang', 'barang.id', '=', 'penjualan_item.barang_id')
            ->where('penjualan.jenis', 'penjualan')->whereNull('penjualan.batal_at')
            ->whereBetween('penjualan.tanggal', [$dari, $sampai]);
    }

    public function index(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);
        $nota = Penjualan::aktif()->whereBetween('tanggal', [$dari, $sampai]);
        $ringkas = (clone $nota)->selectRaw('count(*) as n, coalesce(sum(subtotal),0) as subtotal, coalesce(sum(diskon),0) as diskon,
            coalesce(sum(ongkir),0) as ongkir, coalesce(sum(total),0) as total, coalesce(sum(komisi),0) as komisi')->first();
        $hpp = (float) $this->item($dari, $sampai)->selectRaw('coalesce(sum(penjualan_item.hpp * penjualan_item.qty),0) as s')->value('s');

        $harian = $this->item($dari, $sampai)
            ->selectRaw('date(penjualan.tanggal) as tgl, count(distinct penjualan.id) as nota, sum(penjualan_item.subtotal) as omzet, sum(penjualan_item.hpp * penjualan_item.qty) as hpp')
            ->groupBy('tgl')->orderBy('tgl')->get();

        $kategori = $this->item($dari, $sampai)->join('kategori_barang', 'kategori_barang.id', '=', 'barang.kategori_barang_id')
            ->selectRaw('kategori_barang.nama, sum(penjualan_item.subtotal) as omzet, sum(penjualan_item.hpp * penjualan_item.qty) as hpp')
            ->groupBy('kategori_barang.nama')->orderByDesc('omzet')->get();

        $jenisPelanggan = (clone $nota)->leftJoin('pelanggan', 'pelanggan.id', '=', 'penjualan.pelanggan_id')
            ->selectRaw("coalesce(pelanggan.kategori, 'umum') as kategori, count(*) as n, sum(penjualan.total) as total")
            ->groupBy('kategori')->get()->keyBy('kategori');

        return view('laporan.index', [
            'judul' => 'Laporan Penjualan & Laba',
            'dari' => $dari, 'sampai' => $sampai,
            'ringkas' => $ringkas,
            'hpp' => $hpp,
            'laba' => $ringkas->subtotal - $ringkas->diskon - $hpp,
            'harian' => $harian,
            'kategori' => $kategori,
            'jenisPelanggan' => $jenisPelanggan,
            'uangMasuk' => Pembayaran::whereBetween('tanggal', [$dari, $sampai])->selectRaw('metode, sum(jumlah) as s, count(*) as n')->groupBy('metode')->get(),
            'topPelanggan' => (clone $nota)->whereNotNull('pelanggan_id')->with('pelanggan')
                ->selectRaw('pelanggan_id, sum(total) as total, count(*) as n')->groupBy('pelanggan_id')->orderByDesc('total')->limit(8)->get(),
        ]);
    }

    public function barang(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);
        $urut = in_array($request->get('urut'), ['omzet', 'laba', 'qty']) ? $request->get('urut') : 'omzet';

        $data = $this->item($dari, $sampai)
            ->selectRaw('barang.id, barang.kode, barang.nama, barang.satuan_dasar, barang.stok, count(distinct penjualan.id) as nota,
                sum(penjualan_item.qty * penjualan_item.isi) as qty, sum(penjualan_item.subtotal) as omzet,
                sum(penjualan_item.subtotal - penjualan_item.hpp * penjualan_item.qty) as laba')
            ->groupBy('barang.id', 'barang.kode', 'barang.nama', 'barang.satuan_dasar', 'barang.stok')
            ->orderByDesc($urut)->get();

        return view('laporan.barang', ['judul' => 'Laporan per Barang', 'dari' => $dari, 'sampai' => $sampai, 'data' => $data, 'urut' => $urut]);
    }

    public function komisi()
    {
        $tukang = Pelanggan::where('kategori', 'tukang')->orderBy('nama')->get();
        $penjualan = Penjualan::aktif()->with('pelanggan')->whereNotNull('tukang_id')->latest('tanggal')->get()->groupBy('tukang_id');

        return view('laporan.komisi', [
            'judul' => 'Komisi Tukang',
            'data' => $tukang->map(fn ($t) => (object) [
                'tukang' => $t,
                'nota' => $penjualan->get($t->id, collect()),
                'belum' => $penjualan->get($t->id, collect())->whereNull('komisi_dibayar_at'),
            ])->filter(fn ($r) => $r->nota->isNotEmpty())->sortByDesc(fn ($r) => $r->belum->sum('komisi'))->values(),
        ]);
    }

    public function bayarKomisi(Request $request)
    {
        $tukang = Pelanggan::findOrFail($request->integer('tukang_id'));
        $n = Penjualan::aktif()->where('tukang_id', $tukang->id)->whereNull('komisi_dibayar_at')->get();
        Penjualan::whereIn('id', $n->pluck('id'))->update(['komisi_dibayar_at' => now()]);

        return back()->with('sukses', 'Komisi '.$tukang->nama.' sebesar '.rupiah($n->sum('komisi')).' ditandai sudah dibayar.');
    }
}
