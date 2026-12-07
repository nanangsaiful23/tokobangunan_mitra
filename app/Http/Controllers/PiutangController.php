<?php

namespace App\Http\Controllers;

use App\Models\Giro;
use App\Models\Penjualan;
use App\Services\PenjualanService;
use Illuminate\Http\Request;

class PiutangController extends Controller
{
    public const UMUR = [
        'belum' => 'Belum jatuh tempo',
        '1-30' => 'Telat 1–30 hari',
        '31-60' => 'Telat 31–60 hari',
        '>60' => 'Telat > 60 hari',
    ];

    public static function umur(Penjualan $p): string
    {
        $telat = $p->jatuh_tempo ? (int) $p->jatuh_tempo->diffInDays(today(), false) : 0;

        return match (true) {
            $telat <= 0 => 'belum',
            $telat <= 30 => '1-30',
            $telat <= 60 => '31-60',
            default => '>60',
        };
    }

    public function index(Request $request)
    {
        $nota = Penjualan::belumLunas()->with(['pelanggan', 'proyek', 'giro'])->orderBy('jatuh_tempo')->get();
        $nota->each(fn ($p) => $p->umur = self::umur($p));

        $umur = collect(self::UMUR)->map(fn ($label, $k) => [
            'label' => $label,
            'nilai' => $nota->where('umur', $k)->sum('sisa'),
            'n' => $nota->where('umur', $k)->count(),
        ]);

        $perPelanggan = $nota->groupBy('pelanggan_id')->map(function ($grup) {
            $pl = $grup->first()->pelanggan;

            return (object) [
                'pelanggan' => $pl,
                'nota' => $grup->count(),
                'sisa' => $grup->sum('sisa'),
                'telat' => $grup->filter->terlambat->sum('sisa'),
                'tertua' => $grup->min('jatuh_tempo'),
                'giro' => $grup->flatMap->giro->where('status', 'menunggu')->sum('nominal'),
            ];
        })->sortByDesc('telat')->values();

        if ($request->filled('umur')) {
            $nota = $nota->where('umur', $request->get('umur'));
        }

        return view('piutang.index', [
            'judul' => 'Piutang Pelanggan',
            'umur' => $umur,
            'total' => $umur->sum('nilai'),
            'perPelanggan' => $perPelanggan,
            'nota' => $nota,
        ]);
    }

    public function giro(Request $request)
    {
        $status = $request->get('status', 'menunggu');

        return view('piutang.giro', [
            'judul' => 'Giro Mundur',
            'status' => $status,
            'data' => Giro::with(['pelanggan', 'penjualan'])->where('status', $status)
                ->orderBy($status === 'menunggu' ? 'jatuh_tempo' : 'tanggal_proses', $status === 'menunggu' ? 'asc' : 'desc')->get(),
            'hitung' => Giro::selectRaw('status, count(*) as n, sum(nominal) as s')->groupBy('status')->get()->keyBy('status'),
        ]);
    }

    public function cair(Request $request, Giro $giro)
    {
        abort_unless($giro->status === 'menunggu', 422);
        PenjualanService::cairkanGiro($giro, $request->user());

        return back()->with('sukses', "Giro {$giro->nomor} cair. Piutang {$giro->penjualan->nomor} berkurang ".rupiah($giro->nominal).'.');
    }

    public function tolak(Giro $giro)
    {
        abort_unless($giro->status === 'menunggu', 422);
        $giro->update(['status' => 'ditolak', 'tanggal_proses' => today()]);

        return back()->with('sukses', "Giro {$giro->nomor} ditandai ditolak bank. Tagihan {$giro->penjualan->nomor} kembali terbuka.");
    }
}
