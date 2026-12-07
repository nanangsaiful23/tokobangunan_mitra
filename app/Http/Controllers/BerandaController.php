<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Giro;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Pengiriman;
use App\Models\Penjualan;
use App\Models\PenjualanItem;
use Illuminate\Support\Collection;

class BerandaController extends Controller
{
    public function __invoke()
    {
        $hariIni = Penjualan::aktif()->whereDate('tanggal', today());
        $tujuhHari = Penjualan::aktif()->whereBetween('tanggal', [today()->subDays(7), today()])->sum('total') / 7;

        $harian = Penjualan::aktif()->where('tanggal', '>=', today()->subDays(29))
            ->selectRaw('date(tanggal) as tgl, sum(total) as omzet, count(*) as nota')
            ->groupBy('tgl')->pluck('omzet', 'tgl');
        $grafik = collect(range(29, 0))->map(function ($i) use ($harian) {
            $t = today()->subDays($i);

            return ['tgl' => $t, 'omzet' => (float) ($harian[$t->toDateString()] ?? 0)];
        });

        $labaBulan = PenjualanItem::query()
            ->join('penjualan', 'penjualan.id', '=', 'penjualan_item.penjualan_id')
            ->where('penjualan.jenis', 'penjualan')->whereNull('penjualan.batal_at')
            ->where('penjualan.tanggal', '>=', today()->startOfMonth())
            ->selectRaw('sum(penjualan_item.subtotal) as omzet, sum(penjualan_item.hpp * penjualan_item.qty) as hpp')->first();
        $diskonBulan = Penjualan::aktif()->where('tanggal', '>=', today()->startOfMonth())->sum('diskon');

        $piutang = Penjualan::belumLunas()->selectRaw('sum(total - dibayar) as s, count(*) as n')->first();
        $terlambat = Penjualan::belumLunas()->where('jatuh_tempo', '<', today())->selectRaw('sum(total - dibayar) as s, count(*) as n')->first();
        $cekTutup = $this->barangCekTutup();

        return view('beranda', [
            'judul' => 'Beranda',
            'omzetHariIni' => (clone $hariIni)->sum('total'),
            'notaHariIni' => (clone $hariIni)->count(),
            'rataHarian' => $tujuhHari,
            'uangMasuk' => Pembayaran::whereDate('tanggal', today())->selectRaw('metode, sum(jumlah) as s')->groupBy('metode')->pluck('s', 'metode'),
            'labaBulan' => ($labaBulan->omzet ?? 0) - ($labaBulan->hpp ?? 0) - $diskonBulan,
            'omzetBulan' => Penjualan::aktif()->where('tanggal', '>=', today()->startOfMonth())->sum('total'),
            'piutang' => $piutang,
            'terlambat' => $terlambat,
            'grafik' => $grafik,
            'pengirimanHariIni' => Pengiriman::with(['penjualan.pelanggan', 'kendaraan'])->where('jenis', 'kirim')
                ->where(fn ($q) => $q->whereDate('tanggal', today())->orWhereIn('status', ['dijadwalkan', 'dikirim']))
                ->orderBy('tanggal')->get(),
            'belumKeluar' => Penjualan::aktif()->with('pelanggan')->withStatusKirim()->whereIn('cara_ambil', ['kirim', 'titip'])
                ->where('tanggal', '>=', today()->subDays(45))->latest('tanggal')->get()
                ->filter(fn ($p) => $p->status_kirim !== 'selesai')->take(8),
            'jatuhTempo' => Penjualan::belumLunas()->with('pelanggan')->where('jatuh_tempo', '<=', today()->addDays(7))
                ->orderBy('jatuh_tempo')->limit(8)->get(),
            'giro' => Giro::with('pelanggan')->where('status', 'menunggu')->orderBy('jatuh_tempo')->limit(5)->get(),
            'menipis' => Barang::with('satuan')->where('aktif', true)->whereColumn('stok', '<=', 'stok_minimum')->orderBy('nama')->get(),
            'terlaris' => PenjualanItem::query()
                ->join('penjualan', 'penjualan.id', '=', 'penjualan_item.penjualan_id')
                ->join('barang', 'barang.id', '=', 'penjualan_item.barang_id')
                ->where('penjualan.jenis', 'penjualan')->whereNull('penjualan.batal_at')
                ->where('penjualan.tanggal', '>=', today()->subDays(29))
                ->groupBy('barang.id', 'barang.nama', 'barang.satuan_dasar')
                ->selectRaw('barang.id, barang.nama, barang.satuan_dasar, sum(penjualan_item.subtotal) as omzet, sum(penjualan_item.qty * penjualan_item.isi) as qty')
                ->orderByDesc('omzet')->limit(6)->get(),
            'cekTutup' => $cekTutup,
            'cekTutupOtomatis' => ! Barang::where('aktif', true)->where('cek_harian', true)->exists(),
            'teksCekTutup' => $this->teksCekTutup($cekTutup, auth()->user()->name),
            'terbaru' => Penjualan::aktif()->with('pelanggan')->latest('tanggal')->limit(8)->get(),
        ]);
    }

    /**
     * Barang fast moving untuk dicek stok fisiknya saat tutup toko: yang ditandai "cek harian",
     * atau bila belum ada yang ditandai, 10 barang yang paling sering terjual 30 hari terakhir.
     *
     * @return Collection<int, Barang>
     */
    private function barangCekTutup(): Collection
    {
        $ditandai = Barang::with('satuan')->where('aktif', true)->where('cek_harian', true)->orderBy('nama')->get();
        if ($ditandai->isNotEmpty()) {
            return $ditandai;
        }

        $seringTerjual = PenjualanItem::query()
            ->join('penjualan', 'penjualan.id', '=', 'penjualan_item.penjualan_id')
            ->where('penjualan.jenis', 'penjualan')->whereNull('penjualan.batal_at')
            ->where('penjualan.tanggal', '>=', today()->subDays(29))
            ->groupBy('penjualan_item.barang_id')
            ->orderByRaw('count(*) desc')->limit(10)
            ->pluck('penjualan_item.barang_id');

        return Barang::with('satuan')->where('aktif', true)->whereIn('id', $seringTerjual)->orderBy('nama')->get();
    }

    /**
     * Teks siap tempel ke WhatsApp: stok sistem tiap barang + kolom kosong untuk hasil hitung fisik.
     *
     * @param  Collection<int, Barang>  $barang
     */
    private function teksCekTutup(Collection $barang, string $kasir): string
    {
        $baris = [
            '*CEK STOK TUTUP TOKO*',
            Pengaturan::aktif()->nama_toko,
            tanggal_id(now(), true, true),
            'Kasir: '.$kasir,
            '',
        ];
        foreach ($barang->values() as $i => $b) {
            $baris[] = ($i + 1).'. *'.$b->nama.'*';
            $baris[] = '   Sistem: '.$b->uraiStok();
            $baris[] = '   Real: ....... '.$b->satuan_dasar;
        }
        $baris[] = '';
        $baris[] = 'Catatan selisih:';
        $baris[] = '-';

        return implode("\n", $baris);
    }
}
