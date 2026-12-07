<?php

namespace App\Http\Controllers;

use App\Models\KategoriBarang;
use App\Models\Pelanggan;
use App\Models\Pengaturan;
use App\Services\PenjualanService;
use Illuminate\Http\Request;

class KasirController extends Controller
{
    public function index(Request $request)
    {
        $pelanggan = Pelanggan::with('proyek')->withPiutang()->orderBy('nama')->get()
            ->map(fn (Pelanggan $p) => [
                'id' => $p->id,
                'nama' => $p->nama,
                'kategori' => $p->kategori,
                'kategori_label' => $p->kategori_label,
                'alamat' => $p->alamat,
                'limit' => $p->limit_kredit,
                'tempo' => $p->tempo_hari,
                'piutang' => (float) $p->piutang,
                'proyek' => $p->proyek->where('status', 'berjalan')->map(fn ($r) => ['id' => $r->id, 'nama' => $r->nama, 'alamat' => $r->alamat])->values(),
            ]);

        return view('kasir.index', [
            'judul' => 'Kasir',
            'data' => [
                'barang' => PenjualanService::katalog(),
                'kategori' => KategoriBarang::orderBy('urutan')->get(['id', 'nama']),
                'pelanggan' => $pelanggan,
                'kategoriLabel' => Pelanggan::KATEGORI,
                'batasNego' => Pengaturan::aktif()->batas_nego_persen,
                'pemilik' => $request->user()->isPemilik(),
                'pelangganAwal' => $request->integer('pelanggan') ?: null,
                'url' => route('kasir.simpan'),
            ],
        ]);
    }

    public function simpan(Request $request)
    {
        $penjualan = PenjualanService::simpan($request->all(), $request->user());
        $pesan = $penjualan->is_penawaran
            ? "Penawaran {$penjualan->nomor} tersimpan."
            : "Transaksi {$penjualan->nomor} tersimpan.";

        session()->flash('sukses', $pesan);

        return response()->json(['url' => route('penjualan.show', $penjualan).'?baru=1']);
    }
}
