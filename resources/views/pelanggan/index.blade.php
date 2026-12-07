@extends('layouts.app')

@section('aksi-atas')
    <a href="{{ route('pelanggan.create') }}" class="btn utama">+ Pelanggan baru</a>
@endsection

@section('isi')
    <div class="kartu">
        <div class="kepala">
            <form class="filter" method="get">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama / telepon / kode">
                <select name="kategori">
                    <option value="">Semua jenis</option>
                    @foreach (\App\Models\Pelanggan::KATEGORI as $k => $l)<option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $l }}</option>@endforeach
                </select>
                <button class="btn">Tampilkan</button>
            </form>
            <small class="aksi redup">diurutkan dari belanja 90 hari terbesar</small>
        </div>
        <div class="badan rapat tabel-bungkus">
            <table class="tabel">
                <thead><tr><th>Pelanggan</th><th>Jenis / harga</th><th>Telepon</th><th class="angka">Belanja 90 hari</th><th class="angka">Piutang</th><th class="angka">Limit kredit</th><th>Transaksi terakhir</th></tr></thead>
                <tbody>
                @forelse ($data as $p)
                    <tr data-href="{{ route('pelanggan.show', $p) }}">
                        <td><b>{{ $p->nama }}</b><span class="sub">{{ $p->kode }}{{ $p->proyek_count ? ' · '.$p->proyek_count.' proyek' : '' }}</span></td>
                        <td>{!! badge($p->kategori_label, ['tukang' => 'biru', 'proyek' => 'oranye', 'grosir' => 'kuning'][$p->kategori] ?? '') !!}</td>
                        <td class="nowrap">{{ $p->telepon }}</td>
                        <td class="angka">{{ rupiah($p->belanja90) }}</td>
                        <td class="angka" style="{{ $p->piutang > 0 ? 'color:var(--merah);font-weight:600' : '' }}">{{ $p->piutang > 0 ? rupiah($p->piutang) : '-' }}</td>
                        <td class="angka">{{ $p->limit_kredit > 0 ? rupiah($p->limit_kredit) : '-' }}<span class="sub">{{ $p->tempo_hari ? 'tempo '.$p->tempo_hari.' hari' : 'tunai' }}</span></td>
                        <td>{{ $p->terakhir ? hari_lalu($p->terakhir) : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="kosong">Tidak ada pelanggan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
