@extends('layouts.app')

@section('aksi-atas')
    @if (auth()->user()->isPemilik())<a href="{{ route('harga.massal') }}" class="btn">Ubah harga massal</a>@endif
    <a href="{{ route('barang.create') }}" class="btn utama">+ Barang baru</a>
@endsection

@section('isi')
    @php($pemilik = auth()->user()->isPemilik())
    <div class="kartu">
        <div class="kepala">
            <form class="filter" method="get">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, kode, merek…">
                <select name="kategori">
                    <option value="">Semua kategori</option>
                    @foreach ($kategori as $k)<option value="{{ $k->id }}" @selected(request('kategori') == $k->id)>{{ $k->nama }}</option>@endforeach
                </select>
                <select name="stok"><option value="">Semua stok</option><option value="menipis" @selected(request('stok') === 'menipis')>Stok menipis</option></select>
                <button class="btn">Tampilkan</button>
            </form>
            <small class="aksi redup">{{ $data->count() }} barang</small>
        </div>
        <div class="badan rapat tabel-bungkus">
            <table class="tabel">
                <thead><tr>
                    <th>Barang</th><th>Satuan jual & harga eceran</th><th class="angka">Stok gudang</th><th class="angka">Sudah dipesan</th><th class="angka">Bebas dijual</th>
                    @if ($pemilik)<th class="angka">HPP / satuan dasar</th>@endif<th>Lokasi</th>
                </tr></thead>
                <tbody>
                @php($kat = null)
                @forelse ($data as $b)
                    @if ($kat !== $b->kategori_barang_id)
                        @php($kat = $b->kategori_barang_id)
                        <tr><td colspan="{{ $pemilik ? 7 : 6 }}" style="background:#faf9f6;font-weight:650;font-size:12.5px">{{ $b->kategori->nama }}</td></tr>
                    @endif
                    <tr data-href="{{ route('barang.show', $b) }}" class="{{ $b->aktif ? '' : 'redup' }}">
                        <td><b>{{ $b->nama }}</b><span class="sub">{{ $b->kode }}{{ $b->merek ? ' · '.$b->merek : '' }}</span></td>
                        <td style="font-size:13px">{!! $b->satuan->map(fn ($s) => e($s->nama).($s->isi != 1 ? ' <small class="redup">('.qty($s->isi).' '.e($b->satuan_dasar).')</small>' : '').' <b>'.rupiah($s->harga_umum).'</b>')->implode('<br>') !!}</td>
                        <td class="angka"><span class="stk {{ $b->menipis ? 'habis' : '' }}">{{ qty($b->stok) }} {{ $b->satuan_dasar }}</span>@if ($b->menipis)<span class="sub">min {{ qty($b->stok_minimum) }}</span>@endif</td>
                        <td class="angka">{{ $b->dipesan > 0 ? qty($b->dipesan) : '-' }}</td>
                        <td class="angka tebal">{{ qty($b->stok - $b->dipesan) }}</td>
                        @if ($pemilik)<td class="angka">{{ rupiah($b->harga_pokok) }}</td>@endif
                        <td>{{ $b->lokasi }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="kosong">Barang tidak ditemukan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
