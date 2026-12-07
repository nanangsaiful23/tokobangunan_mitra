<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Penjualan;
use App\Services\PenjualanService;
use Illuminate\Http\Request;

class PenjualanController extends Controller
{
    public function index(Request $request)
    {
        $dari = $request->date('dari') ?? today()->subDays(29);
        $sampai = $request->date('sampai') ?? today();

        $q = Penjualan::query()->where('jenis', 'penjualan')
            ->whereBetween('tanggal', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()]);

        if ($cari = $request->string('q')->trim()->value()) {
            $q->where(fn ($w) => $w->where('nomor', 'like', "%$cari%")
                ->orWhereHas('pelanggan', fn ($p) => $p->where('nama', 'like', "%$cari%")));
        }
        if ($kategori = $request->get('kategori')) {
            $kategori === 'umum_tanpa_nama'
                ? $q->whereNull('pelanggan_id')
                : $q->whereHas('pelanggan', fn ($p) => $p->where('kategori', $kategori));
        }
        match ($request->get('bayar')) {
            'lunas' => $q->whereColumn('dibayar', '>=', 'total')->whereNull('batal_at'),
            'belum' => $q->whereColumn('dibayar', '<', 'total')->whereNull('batal_at'),
            'terlambat' => $q->whereColumn('dibayar', '<', 'total')->whereNull('batal_at')->where('jatuh_tempo', '<', today()),
            'batal' => $q->whereNotNull('batal_at'),
            default => null,
        };
        if ($cara = $request->get('cara')) {
            $q->where('cara_ambil', $cara);
        }

        $ringkas = (clone $q)->whereNull('batal_at')->toBase()
            ->selectRaw('count(*) as n, coalesce(sum(total),0) as total, coalesce(sum(total - dibayar),0) as sisa')->first();
        $q->with(['pelanggan', 'proyek'])->withStatusKirim();

        return view('penjualan.index', [
            'judul' => 'Daftar Penjualan',
            'data' => $q->latest('tanggal')->paginate(25)->withQueryString(),
            'ringkas' => $ringkas,
            'dari' => $dari,
            'sampai' => $sampai,
        ]);
    }

    public function penawaran()
    {
        return view('penjualan.penawaran', [
            'judul' => 'Penawaran Harga',
            'data' => Penjualan::where('jenis', 'penawaran')->with(['pelanggan', 'proyek'])->whereNull('batal_at')
                ->orderByRaw('berlaku_sampai < ? asc', [today()])->latest('tanggal')->paginate(25),
        ]);
    }

    public function show(Penjualan $penjualan)
    {
        $penjualan->load(['items.barang', 'pelanggan', 'proyek', 'tukang', 'user', 'pembayaran.user', 'giro',
            'pengiriman.items.penjualanItem', 'pengiriman.kendaraan']);

        return view('penjualan.show', [
            'judul' => ($penjualan->is_penawaran ? 'Penawaran ' : 'Penjualan ').$penjualan->nomor,
            'p' => $penjualan,
            'kendaraan' => Kendaraan::all(),
        ]);
    }

    public function cetak(Request $request, Penjualan $penjualan)
    {
        $penjualan->load(['items.barang', 'pelanggan', 'proyek', 'user', 'pembayaran']);

        return view('penjualan.cetak', [
            'p' => $penjualan,
            'struk' => $request->get('ukuran') === 'struk',
        ]);
    }

    public function bayar(Request $request, Penjualan $penjualan)
    {
        $hasil = PenjualanService::bayar($penjualan, $request->all(), $request->user());
        $pesan = $hasil instanceof \App\Models\Giro
            ? 'Giro '.$hasil->bank.' '.$hasil->nomor.' dicatat. Piutang berkurang setelah giro cair.'
            : 'Pembayaran '.rupiah($hasil->jumlah).' tercatat.';

        return back()->with('sukses', $pesan);
    }

    public function setujui(Request $request, Penjualan $penjualan)
    {
        abort_unless($penjualan->is_penawaran && ! $penjualan->is_batal, 404);
        $p = PenjualanService::jadikanPenjualan($penjualan, $request->user());

        return redirect()->route('penjualan.show', $p)
            ->with('sukses', "Penawaran disetujui menjadi penjualan {$p->nomor}. Barang tercatat sebagai pesanan, siap dibuatkan surat jalan.");
    }

    public function batal(Request $request, Penjualan $penjualan)
    {
        $data = $request->validate(['alasan' => 'required|string|max:200'], ['alasan.required' => 'Isi alasan pembatalan.']);
        PenjualanService::batal($penjualan, $data['alasan'], $request->user());

        return back()->with('sukses', 'Transaksi dibatalkan. Barang yang sudah keluar dikembalikan ke stok.');
    }
}
