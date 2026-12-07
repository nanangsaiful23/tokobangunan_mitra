@extends('layouts.cetak', ['judul' => $p->nomor, 'kertas' => $struk ? '80mm auto' : 'A5 portrait'])

@section('isi')
@if ($struk)
    <div class="kertas struk">
        <div class="kop">
            <div class="toko">{{ $toko->nama_toko }}</div>
            <div>{{ $toko->alamat }}<br>{{ $toko->kota }} · {{ $toko->telepon }}</div>
        </div>
        <div>{{ $p->nomor }}<br>{{ $p->tanggal->format('d/m/Y H:i') }} · {{ $p->user?->name }}<br>{{ $p->nama_pelanggan }}</div>
        <hr>
        @foreach ($p->items as $it)
            <div>{{ $it->barang->nama }}</div>
            <div style="display:flex;justify-content:space-between"><span>{{ qty($it->qty) }} {{ $it->satuan }} x {{ rupiah($it->harga, false) }}</span><span>{{ rupiah($it->subtotal, false) }}</span></div>
        @endforeach
        <hr>
        <div style="display:flex;justify-content:space-between"><span>Subtotal</span><span>{{ rupiah($p->subtotal, false) }}</span></div>
        @if ($p->diskon > 0)<div style="display:flex;justify-content:space-between"><span>Diskon</span><span>-{{ rupiah($p->diskon, false) }}</span></div>@endif
        @if ($p->ongkir > 0)<div style="display:flex;justify-content:space-between"><span>Ongkir</span><span>{{ rupiah($p->ongkir, false) }}</span></div>@endif
        <div style="display:flex;justify-content:space-between;font-weight:700;font-size:13px"><span>TOTAL</span><span>{{ rupiah($p->total, false) }}</span></div>
        <div style="display:flex;justify-content:space-between"><span>Dibayar</span><span>{{ rupiah($p->dibayar, false) }}</span></div>
        @if ($p->sisa > 0)<div style="display:flex;justify-content:space-between"><span>Sisa (tempo {{ $p->jatuh_tempo?->format('d/m/Y') }})</span><span>{{ rupiah($p->sisa, false) }}</span></div>@endif
        <hr>
        <div style="text-align:center">Terima kasih atas kunjungan Anda</div>
    </div>
@else
    <div class="kertas">
        <div class="kop">
            <div>
                <div class="toko">{{ $toko->nama_toko }}</div>
                <div>{{ $toko->alamat }}<br>{{ $toko->kota }} · Telp/WA {{ $toko->telepon }}</div>
            </div>
            <div class="dok">
                <div class="jenis">{{ $p->is_penawaran ? 'PENAWARAN HARGA' : 'NOTA PENJUALAN' }}</div>
                <div>{{ $p->nomor }}</div>
                <div>{{ tanggal_id($p->tanggal) }}</div>
            </div>
        </div>
        <div class="info">
            <div><b>Kepada</b>: {{ $p->nama_pelanggan }}@if ($p->pelanggan?->telepon)<br><b></b>  {{ $p->pelanggan->telepon }}@endif</div>
            <div>
                @if ($p->proyek)<b>Proyek</b>: {{ $p->proyek->nama }}<br>@endif
                @if ($p->is_penawaran)<b>Berlaku</b>: s.d. {{ tanggal_id($p->berlaku_sampai) }}
                @elseif ($p->jatuh_tempo)<b>Jatuh tempo</b>: {{ tanggal_id($p->jatuh_tempo) }}
                @else <b>Pembayaran</b>: {{ $p->pembayaran->map(fn ($b) => \App\Models\Pembayaran::METODE[$b->metode] ?? $b->metode)->unique()->implode(', ') ?: '-' }}@endif
            </div>
            @if ($p->alamat_kirim)<div style="grid-column:1/-1"><b>Kirim ke</b>: {{ $p->alamat_kirim }}</div>@endif
        </div>
        <table>
            <thead><tr><th style="width:24px">No</th><th>Nama barang</th><th class="r">Jumlah</th><th class="r">Harga</th><th class="r">Subtotal</th></tr></thead>
            <tbody>
            @foreach ($p->items as $i => $it)
                <tr><td class="c">{{ $i + 1 }}</td><td>{{ $it->barang->nama }}</td>
                    <td class="r">{{ qty($it->qty) }} {{ $it->satuan }}</td><td class="r">{{ rupiah($it->harga, false) }}</td><td class="r">{{ rupiah($it->subtotal, false) }}</td></tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="4" class="r">Subtotal</td><td class="r">{{ rupiah($p->subtotal, false) }}</td></tr>
                @if ($p->diskon > 0)<tr><td colspan="4" class="r">Diskon</td><td class="r">-{{ rupiah($p->diskon, false) }}</td></tr>@endif
                @if ($p->ongkir > 0)<tr><td colspan="4" class="r">Ongkos kirim</td><td class="r">{{ rupiah($p->ongkir, false) }}</td></tr>@endif
                <tr class="total"><td colspan="4" class="r">TOTAL</td><td class="r">Rp {{ rupiah($p->total, false) }}</td></tr>
                @unless ($p->is_penawaran)
                    <tr><td colspan="4" class="r">Dibayar</td><td class="r">{{ rupiah($p->dibayar, false) }}</td></tr>
                    @if ($p->sisa > 0)<tr class="total"><td colspan="4" class="r">SISA TAGIHAN</td><td class="r">Rp {{ rupiah($p->sisa, false) }}</td></tr>@endif
                @endunless
            </tfoot>
        </table>
        @if ($p->catatan)<p style="margin-top:8px"><b>Catatan:</b> {{ $p->catatan }}</p>@endif
        <div class="ttd">
            <div>Hormat kami,</div><div>{{ $p->is_penawaran ? 'Disetujui,' : 'Penerima,' }}</div><div>Pengirim,</div>
        </div>
        <div class="catatan">
            @if ($toko->rekening)Pembayaran transfer: <b>{{ $toko->rekening }}</b><br>@endif
            {{ $toko->catatan_nota }}
        </div>
    </div>
@endif
@endsection
