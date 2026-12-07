<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\BarangSatuan;
use App\Models\KategoriBarang;
use App\Models\PenjualanItem;
use App\Services\StokService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BarangController extends Controller
{
    public const KOLOM_HARGA = ['umum' => 'Eceran', 'tukang' => 'Tukang', 'proyek' => 'Proyek', 'grosir' => 'Grosir'];

    public function index(Request $request)
    {
        $q = Barang::query()->withDipesan()->with(['kategori', 'satuan']);
        if ($cari = $request->string('q')->trim()->value()) {
            foreach (preg_split('/\s+/', $cari) as $kata) {
                $q->where(fn ($w) => $w->where('nama', 'like', "%$kata%")->orWhere('kode', 'like', "%$kata%")->orWhere('merek', 'like', "%$kata%"));
            }
        }
        if ($k = $request->integer('kategori')) {
            $q->where('kategori_barang_id', $k);
        }
        if ($request->get('stok') === 'menipis') {
            $q->whereColumn('stok', '<=', 'stok_minimum');
        }

        return view('barang.index', [
            'judul' => 'Barang & Harga',
            'data' => $q->orderBy('kategori_barang_id')->orderBy('nama')->get(),
            'kategori' => KategoriBarang::orderBy('urutan')->get(),
        ]);
    }

    public function show(Barang $barang)
    {
        $barang->load(['satuan', 'kategori']);
        $terjual = PenjualanItem::query()->join('penjualan', 'penjualan.id', '=', 'penjualan_item.penjualan_id')
            ->where('penjualan_item.barang_id', $barang->id)->where('penjualan.jenis', 'penjualan')->whereNull('penjualan.batal_at');

        return view('barang.show', [
            'judul' => $barang->nama,
            'b' => $barang,
            'dipesan' => $barang->dipesan_qty,
            'mutasi' => $barang->mutasi()->with('user')->latest('tanggal')->latest('id')->paginate(20),
            'terjual30' => (clone $terjual)->where('penjualan.tanggal', '>=', today()->subDays(29))
                ->selectRaw('coalesce(sum(penjualan_item.qty * penjualan_item.isi),0) as qty, coalesce(sum(penjualan_item.subtotal),0) as omzet, coalesce(sum(penjualan_item.hpp * penjualan_item.qty),0) as hpp')->first(),
            'pembeli' => (clone $terjual)->where('penjualan.tanggal', '>=', today()->subDays(89))
                ->leftJoin('pelanggan', 'pelanggan.id', '=', 'penjualan.pelanggan_id')
                ->selectRaw("coalesce(pelanggan.nama, 'Pelanggan Umum') as nama, sum(penjualan_item.qty * penjualan_item.isi) as qty, sum(penjualan_item.subtotal) as omzet")
                ->groupBy('nama')->orderByDesc('omzet')->limit(5)->get(),
        ]);
    }

    public function create()
    {
        return view('barang.form', [
            'judul' => 'Barang baru',
            'b' => new Barang(['aktif' => true]),
            'satuan' => collect([new BarangSatuan(['isi' => 1, 'utama' => true])]),
            'kategori' => KategoriBarang::orderBy('urutan')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $b = DB::transaction(function () use ($request) {
            $b = Barang::create($this->validasi($request) + ['stok' => 0]);
            $this->simpanSatuan($b, $request);
            $awal = angka($request->get('stok_awal'));
            if ($awal > 0) {
                StokService::mutasi($b, $awal, 'saldo_awal', 'SALDO-AWAL', 'Stok awal barang baru');
            }

            return $b;
        });

        return redirect()->route('barang.show', $b)->with('sukses', 'Barang ditambahkan.');
    }

    public function edit(Barang $barang)
    {
        return view('barang.form', [
            'judul' => 'Ubah '.$barang->nama,
            'b' => $barang,
            'satuan' => $barang->satuan,
            'kategori' => KategoriBarang::orderBy('urutan')->get(),
        ]);
    }

    public function update(Request $request, Barang $barang)
    {
        DB::transaction(function () use ($request, $barang) {
            $barang->update($this->validasi($request, $barang));
            $this->simpanSatuan($barang, $request);
        });

        return redirect()->route('barang.show', $barang)->with('sukses', 'Data barang & harga diperbarui.');
    }

    public function opname(Request $request, Barang $barang)
    {
        $request->validate(['stok_fisik' => 'required'], ['stok_fisik.required' => 'Isi hasil hitung stok fisik.']);
        $m = StokService::opname($barang, angka($request->get('stok_fisik')), $request->get('keterangan'));

        return back()->with('sukses', $m
            ? 'Stok disesuaikan '.($m->qty > 0 ? '+' : '').qty($m->qty).' '.$barang->satuan_dasar.' (tercatat di kartu stok).'
            : 'Stok fisik sama dengan catatan, tidak ada penyesuaian.');
    }

    public function hargaMassal(Request $request)
    {
        $kategori = KategoriBarang::orderBy('urutan')->get();
        $persen = (float) str_replace(',', '.', (string) $request->get('persen', ''));
        $pratinjau = collect();
        if ($request->filled('kategori') && $persen != 0) {
            $pratinjau = BarangSatuan::with('barang')->whereHas('barang', fn ($q) => $q->where('kategori_barang_id', $request->integer('kategori')))
                ->get()->sortBy('barang.nama')->map(fn ($s) => (object) [
                    's' => $s,
                    'lama' => $s->harga_umum,
                    'baru' => $this->bulatkan($s->harga_umum * (1 + $persen / 100)),
                ]);
        }

        return view('barang.harga-massal', ['judul' => 'Ubah harga massal', 'kategori' => $kategori, 'persen' => $persen, 'pratinjau' => $pratinjau]);
    }

    public function simpanHargaMassal(Request $request)
    {
        $persen = (float) str_replace(',', '.', (string) $request->get('persen'));
        $ids = (array) $request->get('satuan', []);
        abort_if($persen == 0 || ! $ids, 422);
        $n = 0;
        foreach (BarangSatuan::findMany($ids) as $s) {
            foreach (array_keys(self::KOLOM_HARGA) as $k) {
                $s->{'harga_'.$k} = $this->bulatkan($s->{'harga_'.$k} * (1 + $persen / 100));
            }
            $s->save();
            $n++;
        }

        return redirect()->route('barang.index', ['kategori' => $request->get('kategori')])
            ->with('sukses', "Harga $n satuan barang ".($persen > 0 ? 'naik' : 'turun').' '.qty(abs($persen)).'% (semua lapis harga).');
    }

    private function bulatkan(float $h): float
    {
        $b = $h >= 100000 ? 500 : ($h >= 10000 ? 100 : ($h >= 1000 ? 50 : 10));

        return round($h / $b) * $b;
    }

    private function validasi(Request $request, ?Barang $barang = null): array
    {
        $data = $request->validate([
            'kode' => ['required', 'max:20', Rule::unique('barang', 'kode')->ignore($barang?->id)],
            'nama' => 'required|max:150',
            'kategori_barang_id' => 'required|exists:kategori_barang,id',
            'merek' => 'nullable|max:60',
            'satuan_dasar' => 'required|max:20',
            'stok_minimum' => 'nullable',
            'lokasi' => 'nullable|max:60',
            'keterangan' => 'nullable|max:200',
            'harga_pokok' => 'nullable',
        ]);
        $data['stok_minimum'] = angka($data['stok_minimum'] ?? 0);
        $data['harga_pokok'] = angka($data['harga_pokok'] ?? 0);
        $data['aktif'] = $request->boolean('aktif', true);
        $data['cek_harian'] = $request->boolean('cek_harian');

        return $data;
    }

    private function simpanSatuan(Barang $b, Request $request): void
    {
        $rows = collect($request->get('satuan', []))->filter(fn ($r) => trim($r['nama'] ?? '') !== '');
        $utama = (int) $request->get('utama', 0);
        $dipakai = [];
        foreach ($rows->values() as $i => $r) {
            $data = [
                'nama' => trim($r['nama']),
                'isi' => max(0.0001, angka($r['isi'] ?? 1)),
                'harga_umum' => angka($r['harga_umum'] ?? 0),
                'harga_tukang' => angka($r['harga_tukang'] ?? 0) ?: angka($r['harga_umum'] ?? 0),
                'harga_proyek' => angka($r['harga_proyek'] ?? 0) ?: angka($r['harga_umum'] ?? 0),
                'harga_grosir' => angka($r['harga_grosir'] ?? 0) ?: angka($r['harga_umum'] ?? 0),
                'utama' => $i === $utama,
            ];
            $s = ! empty($r['id']) ? $b->satuan()->find($r['id']) : null;
            $s ? $s->update($data) : $s = $b->satuan()->create($data);
            $dipakai[] = $s->id;
        }
        $b->satuan()->whereNotIn('id', $dipakai)->get()->each(fn ($s) => $s->delete());
    }
}
