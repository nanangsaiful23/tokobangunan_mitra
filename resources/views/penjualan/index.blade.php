@extends('layouts.app')

@section('aksi-atas')
    <a href="{{ route('kasir') }}" class="btn utama">+ Transaksi baru</a>
@endsection

@section('isi')
    <div class="kartu">
        <div class="kepala">
            <form class="filter" method="get">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nomor nota / nama pelanggan">
                <input type="date" name="dari" value="{{ $dari->toDateString() }}" title="Dari tanggal">
                <input type="date" name="sampai" value="{{ $sampai->toDateString() }}" title="Sampai tanggal">
                <select name="kategori">
                    <option value="">Semua pelanggan</option>
                    <option value="umum_tanpa_nama" @selected(request('kategori') === 'umum_tanpa_nama')>Umum tanpa nama</option>
                    @foreach (\App\Models\Pelanggan::KATEGORI as $k => $l)
                        <option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $l }}</option>
                    @endforeach
                </select>
                <select name="bayar">
                    <option value="">Semua status bayar</option>
                    @foreach (['lunas' => 'Lunas', 'belum' => 'Belum lunas', 'terlambat' => 'Lewat jatuh tempo', 'batal' => 'Dibatalkan'] as $k => $l)
                        <option value="{{ $k }}" @selected(request('bayar') === $k)>{{ $l }}</option>
                    @endforeach
                </select>
                <select name="cara">
                    <option value="">Semua pengambilan</option>
                    @foreach (\App\Models\Penjualan::CARA_AMBIL as $k => $l)
                        <option value="{{ $k }}" @selected(request('cara') === $k)>{{ $l }}</option>
                    @endforeach
                </select>
                <button class="btn">Tampilkan</button>
                @if (request()->query())<a href="{{ route('penjualan.index') }}" class="btn">Reset</a>@endif
            </form>
        </div>
        <div class="badan" style="display:flex;gap:28px;flex-wrap:wrap;padding:12px 16px;background:#faf9f6;border-bottom:1px solid var(--garis)">
            <div><small class="redup">Jumlah nota</small><div class="tebal">{{ number_format($ringkas->n, 0, ',', '.') }}</div></div>
            <div><small class="redup">Total penjualan</small><div class="tebal">{{ rupiah($ringkas->total) }}</div></div>
            <div><small class="redup">Belum terbayar</small><div class="tebal" style="color:var(--merah)">{{ rupiah($ringkas->sisa) }}</div></div>
        </div>
        <div class="badan rapat tabel-bungkus">
            <table class="tabel">
                <thead><tr>
                    <th>Nomor</th><th>Tanggal</th><th>Pelanggan / Proyek</th><th>Pengambilan</th>
                    <th class="angka">Total</th><th class="angka">Sisa</th><th>Bayar</th><th>Barang</th>
                </tr></thead>
                <tbody>
                @forelse ($data as $p)
                    <tr data-href="{{ route('penjualan.show', $p) }}" class="{{ $p->is_batal ? 'redup' : '' }}">
                        <td class="mono">{{ $p->nomor }}@if ($p->nomor_penawaran)<span class="sub">dari {{ $p->nomor_penawaran }}</span>@endif</td>
                        <td class="nowrap">{{ tanggal_id($p->tanggal) }}<span class="sub">{{ $p->tanggal->format('H:i') }}</span></td>
                        <td>{{ $p->nama_pelanggan }}<span class="sub">{{ $p->proyek?->nama ?? ($p->pelanggan?->kategori_label ?? 'Eceran') }}</span></td>
                        <td>{{ \App\Models\Penjualan::CARA_AMBIL[$p->cara_ambil] }}</td>
                        <td class="angka">{{ rupiah($p->total) }}</td>
                        <td class="angka">{{ $p->sisa > 0 && ! $p->is_batal ? rupiah($p->sisa) : '-' }}</td>
                        <td>{!! badge_bayar($p) !!}@if ($p->jatuh_tempo && $p->sisa > 0 && ! $p->is_batal)<span class="sub">tempo {{ tanggal_id($p->jatuh_tempo) }}</span>@endif</td>
                        <td>{!! $p->is_batal ? '' : badge_kirim($p->status_kirim, $p->cara_ambil) !!}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="kosong">Tidak ada transaksi pada filter ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.halaman', ['p' => $data])
    </div>
@endsection
