@extends('layouts.app')

@section('aksi-atas')
    <a href="{{ route('pembelian.create') }}" class="btn utama">+ Barang masuk (pembelian)</a>
@endsection

@section('isi')
    <div class="grid grid-3">
        <div class="kartu stat"><div class="label">Nilai persediaan (harga pokok)</div><div class="nilai">{{ rupiah($nilai) }}</div><div class="catatan">seluruh barang di gudang & halaman</div></div>
        <a class="kartu stat {{ $menipis->count() ? 'peringatan' : '' }}" href="?tab=menipis"><div class="label">Stok menipis</div><div class="nilai">{{ $menipis->count() }} barang</div><div class="catatan">di bawah stok minimum</div></a>
        <a class="kartu stat" href="?tab=dipesan"><div class="label">Barang milik pelanggan di gudang</div><div class="nilai">{{ $dipesan->count() }} barang</div><div class="catatan">sudah dibeli, belum dikirim/diambil</div></a>
    </div>

    <div class="tab" style="margin-top:16px">
        <a href="?tab=menipis" class="{{ $tab === 'menipis' ? 'aktif' : '' }}">Stok menipis</a>
        <a href="?tab=dipesan" class="{{ $tab === 'dipesan' ? 'aktif' : '' }}">Sudah dipesan</a>
        <a href="?tab=kategori" class="{{ $tab === 'kategori' ? 'aktif' : '' }}">Nilai per kategori</a>
        <a href="?tab=mutasi" class="{{ $tab === 'mutasi' ? 'aktif' : '' }}">Mutasi stok terbaru</a>
    </div>

    <div class="kartu">
        <div class="badan rapat tabel-bungkus">
            @if ($tab === 'menipis')
                <table class="tabel">
                    <thead><tr><th>Barang</th><th class="angka">Stok</th><th class="angka">Minimum</th><th class="angka">Sudah dipesan</th><th>Kondisi</th><th>Lokasi</th></tr></thead>
                    <tbody>
                    @forelse ($menipis as $b)
                        <tr data-href="{{ route('barang.show', $b) }}">
                            <td><b>{{ $b->nama }}</b><span class="sub">{{ $b->kode }} · {{ $b->kategori->nama }}</span></td>
                            <td class="angka"><span class="stk habis">{{ $b->uraiStok() }}</span></td>
                            <td class="angka">{{ qty($b->stok_minimum) }} {{ $b->satuan_dasar }}</td>
                            <td class="angka">{{ $b->dipesan > 0 ? qty($b->dipesan) : '-' }}</td>
                            <td style="min-width:120px"><div class="progress"><div style="width:{{ $b->stok_minimum > 0 ? min(100, $b->stok / $b->stok_minimum * 100) : 0 }}%;background:var(--merah)"></div></div></td>
                            <td>{{ $b->lokasi }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="kosong">Semua stok di atas minimum.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            @elseif ($tab === 'dipesan')
                <table class="tabel">
                    <thead><tr><th>Barang</th><th class="angka">Stok fisik</th><th class="angka">Milik pelanggan</th><th class="angka">Bebas dijual</th></tr></thead>
                    <tbody>
                    @foreach ($dipesan as $b)
                        <tr data-href="{{ route('barang.show', $b) }}">
                            <td><b>{{ $b->nama }}</b><span class="sub">{{ $b->kode }}</span></td>
                            <td class="angka">{{ qty($b->stok) }} {{ $b->satuan_dasar }}</td>
                            <td class="angka" style="color:var(--aksen-tua)">{{ qty($b->dipesan) }}</td>
                            <td class="angka tebal" style="{{ $b->stok - $b->dipesan < 0 ? 'color:var(--merah)' : '' }}">{{ qty($b->stok - $b->dipesan) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @elseif ($tab === 'kategori')
                @php($maks = max(1, $perKategori->max('nilai')))
                <table class="tabel">
                    <thead><tr><th>Kategori</th><th class="angka">Jenis barang</th><th class="angka">Nilai persediaan</th><th style="width:40%"></th></tr></thead>
                    <tbody>
                    @foreach ($perKategori as $k)
                        <tr><td>{{ $k->nama }}</td><td class="angka">{{ $k->jenis }}</td><td class="angka">{{ rupiah($k->nilai) }}</td><td><div class="progress"><div style="width:{{ $k->nilai / $maks * 100 }}%"></div></div></td></tr>
                    @endforeach
                    </tbody>
                </table>
            @else
                <div style="padding:10px 12px;border-bottom:1px solid var(--garis)">
                    <form class="filter" method="get"><input type="hidden" name="tab" value="mutasi">
                        <select name="jenis"><option value="">Semua jenis</option>@foreach (\App\Models\MutasiStok::JENIS as $k => $l)<option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $l }}</option>@endforeach</select>
                        <button class="btn">Tampilkan</button></form>
                </div>
                <table class="tabel">
                    <thead><tr><th>Waktu</th><th>Barang</th><th>Jenis</th><th>Referensi</th><th>Keterangan</th><th class="angka">Jumlah</th><th class="angka">Saldo</th></tr></thead>
                    <tbody>
                    @foreach ($mutasi as $m)
                        <tr data-href="{{ route('barang.show', $m->barang_id) }}">
                            <td class="nowrap">{{ tanggal_id($m->tanggal, false, true) }}</td>
                            <td>{{ $m->barang->nama }}</td>
                            <td>{!! badge(\App\Models\MutasiStok::JENIS[$m->jenis] ?? $m->jenis, ['masuk' => 'hijau', 'saldo_awal' => 'hijau', 'keluar' => 'oranye', 'penyesuaian' => 'kuning'][$m->jenis] ?? '') !!}</td>
                            <td class="mono">{{ $m->referensi }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($m->keterangan, 50) }}</td>
                            <td class="angka" style="color:{{ $m->qty < 0 ? 'var(--aksen-tua)' : 'var(--hijau)' }}">{{ $m->qty > 0 ? '+' : '' }}{{ qty($m->qty) }} {{ $m->barang->satuan_dasar }}</td>
                            <td class="angka">{{ qty($m->stok_akhir) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </div>
        @if ($mutasi) @include('partials.halaman', ['p' => $mutasi]) @endif
    </div>
@endsection
