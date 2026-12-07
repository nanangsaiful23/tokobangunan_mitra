@extends('layouts.cetak', ['judul' => $k->nomor, 'kertas' => 'A5 landscape'])

@section('isi')
    @php($p = $k->penjualan)
    <div class="kertas lebar">
        <div class="kop">
            <div>
                <div class="toko">{{ $toko->nama_toko }}</div>
                <div>{{ $toko->alamat }}, {{ $toko->kota }} · Telp/WA {{ $toko->telepon }}</div>
            </div>
            <div class="dok">
                <div class="jenis">SURAT JALAN</div>
                <div>{{ $k->nomor }}</div>
                <div>{{ tanggal_id($k->tanggal, false, true) }}</div>
            </div>
        </div>
        <div class="info">
            <div><b>Kepada</b>: {{ $p->nama_pelanggan }}@if ($p->pelanggan?->telepon) ({{ $p->pelanggan->telepon }})@endif<br>
                <b>Alamat</b>: {{ $k->alamat }}</div>
            <div><b>Ref. nota</b>: {{ $p->nomor }}@if ($p->proyek)<br><b>Proyek</b>: {{ $p->proyek->nama }}@endif<br>
                <b>Kendaraan</b>: {{ $k->kendaraan?->nama }} {{ $k->kendaraan?->nopol }} · Sopir: {{ $k->sopir }}</div>
        </div>
        <table>
            <thead><tr><th style="width:30px">No</th><th>Nama barang</th><th class="r" style="width:140px">Jumlah</th><th style="width:200px">Keterangan</th></tr></thead>
            <tbody>
            @foreach ($k->items as $i => $it)
                <tr><td class="c">{{ $i + 1 }}</td><td>{{ $it->penjualanItem->barang->nama }}</td>
                    <td class="r"><b>{{ qty($it->qty) }} {{ $it->penjualanItem->satuan }}</b></td>
                    <td>@if ($it->penjualanItem->qty > $it->qty)kirim bertahap ({{ qty($it->penjualanItem->qty) }} total)@endif</td></tr>
            @endforeach
            </tbody>
        </table>
        @if ($k->catatan)<p style="margin-top:8px"><b>Catatan:</b> {{ $k->catatan }}</p>@endif
        <div class="ttd">
            <div>Bagian gudang,</div><div>Sopir,</div><div>Penerima,</div>
        </div>
        <div class="catatan">Barang telah diterima dalam keadaan baik dan jumlah yang sesuai. Lembar putih untuk penerima, lembar merah untuk toko.</div>
    </div>
@endsection
