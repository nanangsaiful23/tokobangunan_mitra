<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Pengiriman;
use App\Models\Penjualan;
use App\Services\PenjualanService;
use Illuminate\Http\Request;

class PengirimanController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'jadwal');

        $menunggu = Penjualan::aktif()->with(['pelanggan', 'proyek', 'items.barang'])->withStatusKirim()
            ->whereIn('cara_ambil', ['kirim', 'titip'])->where('tanggal', '>=', today()->subDays(60))
            ->oldest('tanggal')->get()->filter(fn ($p) => $p->status_kirim !== 'selesai')->values();

        $data = match ($tab) {
            'riwayat' => Pengiriman::with(['penjualan.pelanggan', 'kendaraan', 'items'])
                ->when($request->get('kendaraan'), fn ($q, $k) => $q->where('kendaraan_id', $k))
                ->when($request->get('jenis'), fn ($q, $j) => $q->where('jenis', $j))
                ->latest('tanggal')->paginate(30)->withQueryString(),
            default => Pengiriman::with(['penjualan.pelanggan', 'penjualan.proyek', 'kendaraan', 'items.penjualanItem.barang'])
                ->where('jenis', 'kirim')
                ->where(fn ($q) => $q->whereIn('status', ['dijadwalkan', 'dikirim'])->orWhereDate('tanggal', today()))
                ->orderBy('tanggal')->get(),
        };

        return view('pengiriman.index', [
            'judul' => 'Pengiriman',
            'tab' => $tab,
            'data' => $data,
            'menunggu' => $menunggu,
            'kendaraan' => Kendaraan::all(),
        ]);
    }

    public function create(Request $request, Penjualan $penjualan)
    {
        abort_if($penjualan->is_penawaran || $penjualan->is_batal, 404);
        $penjualan->load(['items.barang', 'pelanggan', 'proyek']);

        return view('pengiriman.create', [
            'judul' => 'Barang keluar · '.$penjualan->nomor,
            'p' => $penjualan,
            'jenis' => $request->get('jenis') === 'ambil' ? 'ambil' : 'kirim',
            'kendaraan' => Kendaraan::all(),
        ]);
    }

    public function store(Request $request, Penjualan $penjualan)
    {
        $jenis = $request->get('jenis') === 'ambil' ? 'ambil' : 'kirim';
        $kendaraan = Kendaraan::find($request->get('kendaraan_id'));
        $k = PenjualanService::keluarkan($penjualan, (array) $request->get('qty', []), [
            'jenis' => $jenis,
            'tanggal' => $request->date('tanggal') ? $request->date('tanggal')->setTimeFrom(now()) : now(),
            'kendaraan_id' => $kendaraan?->id,
            'sopir' => $request->get('sopir') ?: $kendaraan?->sopir,
            'alamat' => $request->get('alamat'),
            'penerima' => $jenis === 'ambil' ? ($request->get('penerima') ?: $penjualan->nama_pelanggan) : null,
            'catatan' => $request->get('catatan'),
        ], $request->user());

        return redirect()->route('penjualan.show', $penjualan)->with('sukses', $jenis === 'kirim'
            ? "Surat jalan {$k->nomor} dibuat. Stok gudang sudah dikurangi. Silakan cetak surat jalan."
            : "Pengambilan {$k->nomor} dicatat. Stok gudang sudah dikurangi.");
    }

    public function cetak(Pengiriman $pengiriman)
    {
        $pengiriman->load(['penjualan.pelanggan', 'penjualan.proyek', 'kendaraan', 'items.penjualanItem.barang']);

        return view('pengiriman.cetak', ['k' => $pengiriman]);
    }

    public function status(Request $request, Pengiriman $pengiriman)
    {
        $status = $request->get('status');
        abort_unless(in_array($status, ['dikirim', 'diterima']), 422);
        $pengiriman->update([
            'status' => $status,
            'penerima' => $status === 'diterima' ? ($request->get('penerima') ?: 'Ybs') : $pengiriman->penerima,
            'diterima_at' => $status === 'diterima' ? now() : null,
        ]);

        return back()->with('sukses', "{$pengiriman->nomor}: ".Pengiriman::STATUS[$status].'.');
    }
}
