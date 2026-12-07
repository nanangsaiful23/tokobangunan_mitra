<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\Penjualan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PelangganController extends Controller
{
    public function index(Request $request)
    {
        $q = Pelanggan::query()->withPiutang()->withCount('proyek')
            ->addSelect(['terakhir' => Penjualan::selectRaw('max(tanggal)')->whereColumn('pelanggan_id', 'pelanggan.id')->aktif()])
            ->addSelect(['belanja90' => Penjualan::selectRaw('coalesce(sum(total),0)')->whereColumn('pelanggan_id', 'pelanggan.id')->aktif()
                ->where('tanggal', '>=', today()->subDays(90))]);

        if ($cari = $request->string('q')->trim()->value()) {
            $q->where(fn ($w) => $w->where('nama', 'like', "%$cari%")->orWhere('telepon', 'like', "%$cari%")->orWhere('kode', 'like', "%$cari%"));
        }
        if ($k = $request->get('kategori')) {
            $q->where('kategori', $k);
        }

        return view('pelanggan.index', [
            'judul' => 'Pelanggan & Proyek',
            'data' => $q->orderByDesc('belanja90')->get(),
        ]);
    }

    public function create()
    {
        return view('pelanggan.form', ['judul' => 'Pelanggan baru', 'p' => new Pelanggan(['kategori' => 'umum'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $data['kode'] = 'PLG-'.str_pad((string) (Pelanggan::max('id') + 1), 3, '0', STR_PAD_LEFT);
        $p = Pelanggan::create($data);

        return redirect()->route('pelanggan.show', $p)->with('sukses', 'Pelanggan ditambahkan.');
    }

    public function show(Pelanggan $pelanggan)
    {
        $penjualan = $pelanggan->penjualan()->with('proyek')->withStatusKirim()->latest('tanggal')->paginate(15);
        $aktif = $pelanggan->penjualan()->aktif();

        return view('pelanggan.show', [
            'judul' => $pelanggan->nama,
            'p' => $pelanggan->load('proyek'),
            'penjualan' => $penjualan,
            'statistik' => [
                'total' => (clone $aktif)->sum('total'),
                'nota' => (clone $aktif)->count(),
                'piutang' => $pelanggan->piutang_saat_ini,
                'terlambat' => (clone $aktif)->whereColumn('dibayar', '<', 'total')->where('jatuh_tempo', '<', today())->sum(\Illuminate\Support\Facades\DB::raw('total - dibayar')),
                'pertama' => (clone $aktif)->min('tanggal'),
            ],
            'perantara' => $pelanggan->kategori === 'tukang'
                ? Penjualan::aktif()->with('pelanggan')->where('tukang_id', $pelanggan->id)->latest('tanggal')->limit(10)->get()
                : collect(),
            'proyekNilai' => Penjualan::aktif()->where('pelanggan_id', $pelanggan->id)->whereNotNull('proyek_id')
                ->selectRaw('proyek_id, sum(total) as total, count(*) as n')->groupBy('proyek_id')->get()->keyBy('proyek_id'),
        ]);
    }

    public function edit(Pelanggan $pelanggan)
    {
        return view('pelanggan.form', ['judul' => 'Ubah pelanggan', 'p' => $pelanggan]);
    }

    public function update(Request $request, Pelanggan $pelanggan)
    {
        $pelanggan->update($this->validasi($request));

        return redirect()->route('pelanggan.show', $pelanggan)->with('sukses', 'Data pelanggan diperbarui.');
    }

    public function tambahProyek(Request $request, Pelanggan $pelanggan)
    {
        $data = $request->validate(['nama' => 'required|max:150', 'alamat' => 'nullable|max:255']);
        $pelanggan->proyek()->create($data);

        return back()->with('sukses', 'Proyek ditambahkan.');
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'nama' => 'required|max:150',
            'kategori' => ['required', Rule::in(array_keys(Pelanggan::KATEGORI))],
            'telepon' => 'nullable|max:30',
            'alamat' => 'nullable|max:255',
            'limit_kredit' => 'nullable',
            'tempo_hari' => 'nullable|integer|min:0|max:180',
            'catatan' => 'nullable|max:255',
        ]);
        $data['limit_kredit'] = angka($data['limit_kredit'] ?? 0);
        $data['tempo_hari'] = (int) ($data['tempo_hari'] ?? 0);

        return $data;
    }
}
