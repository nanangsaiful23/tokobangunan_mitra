@extends('layouts.app')

@section('isi')
    <div class="grid grid-21">
        <div class="kartu">
            <div class="badan rapat tabel-bungkus">
                <table class="tabel">
                    <thead><tr><th>Supplier</th><th>Produk</th><th>Kontak</th><th class="angka">Pembelian 90 hari</th><th class="angka">Hutang</th><th>Terakhir</th></tr></thead>
                    <tbody>
                    @foreach ($data as $s)
                        <tr data-href="{{ route('pembelian.index', ['supplier' => $s->id]) }}">
                            <td><b>{{ $s->nama }}</b><span class="sub">{{ $s->alamat }}</span></td>
                            <td style="font-size:13px">{{ $s->produk }}<span class="sub">tempo {{ $s->tempo_hari ? $s->tempo_hari.' hari' : 'tunai' }}</span></td>
                            <td class="nowrap">{{ $s->kontak }}<span class="sub">{{ $s->telepon }}</span></td>
                            <td class="angka">{{ rupiah($s->beli90) }}</td>
                            <td class="angka" style="{{ $s->hutang > 0 ? 'color:var(--merah);font-weight:600' : '' }}">{{ $s->hutang > 0 ? rupiah($s->hutang) : '-' }}</td>
                            <td>{{ $s->terakhir ? tanggal_id($s->terakhir) : '-' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <form class="kartu" method="post" action="{{ route('supplier.store') }}">
            @csrf
            <div class="kepala"><h2>Supplier baru</h2></div>
            <div class="badan">
                <div class="isian"><label>Nama</label><input type="text" name="nama" required></div>
                <div class="baris-form">
                    <div class="isian"><label>Kontak</label><input type="text" name="kontak"></div>
                    <div class="isian"><label>Telepon</label><input type="text" name="telepon"></div>
                </div>
                <div class="isian"><label>Alamat</label><input type="text" name="alamat"></div>
                <div class="isian"><label>Produk / merek</label><input type="text" name="produk"></div>
                <div class="isian"><label>Tempo pembayaran (hari)</label><input type="number" name="tempo_hari" value="30" min="0"></div>
                <button class="btn utama">Simpan</button>
            </div>
        </form>
    </div>
@endsection
