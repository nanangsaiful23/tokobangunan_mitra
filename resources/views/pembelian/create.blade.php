@extends('layouts.app')

@section('isi')
<div class="kasir">
    <div class="cari-wrap">
        <div class="kartu">
            <div class="badan" style="padding-bottom:6px">
                <input type="search" class="cari" id="cari" placeholder="Cari barang yang datang…" autocomplete="off" autofocus>
                <div class="chip-kat" id="chip-kat"></div>
            </div>
            <div class="hasil" id="hasil"></div>
        </div>
    </div>
    <div class="kartu">
        <div class="badan">
            <div class="isian"><label>Supplier</label>
                <select id="supplier">@foreach ($supplier as $s)<option value="{{ $s->id }}" data-tempo="{{ $s->tempo_hari }}">{{ $s->nama }}</option>@endforeach</select></div>
            <div class="baris-form">
                <div><label>No. faktur supplier</label><input type="text" id="no_faktur" placeholder="INV/…"></div>
                <div><label>Tanggal terima</label><input type="date" id="tanggal" value="{{ today()->toDateString() }}"></div>
            </div>
        </div>
        <div class="keranjang" id="keranjang"></div>
        <div class="ringkasan">
            <div class="brs"><span>Subtotal</span><b id="subtotal">Rp 0</b></div>
            <div class="brs"><span>Diskon faktur</span><input type="text" id="diskon" data-rupiah placeholder="0"></div>
            <div class="brs"><span>Ongkos angkut / bongkar</span><input type="text" id="angkut" data-rupiah placeholder="0"></div>
            <div class="brs" style="border-top:1px solid var(--garis);margin-top:6px;padding-top:8px"><span class="tebal">TOTAL FAKTUR</span><span class="total" id="total">Rp 0</span></div>
        </div>
        <div class="badan" style="border-top:1px solid var(--garis)">
            <label>Pembayaran</label>
            <div class="pilihan" style="margin-bottom:8px">
                <label><input type="radio" name="bayar" value="tempo" checked><span>Tempo (hutang)</span></label>
                <label><input type="radio" name="bayar" value="lunas"><span>Lunas sekarang</span></label>
            </div>
            <div class="isian" id="wrap-jt"><label>Jatuh tempo</label><input type="date" id="jatuh_tempo"></div>
            <p class="bantu redup">Stok bertambah dalam satuan dasar dan harga pokok (HPP) dihitung ulang rata-rata, termasuk diskon & ongkos angkut.</p>
            <div id="pesan-error" class="flash gagal" hidden></div>
            <button class="btn utama besar penuh" id="btn-simpan">Simpan pembelian</button>
        </div>
    </div>
</div>
@endsection

@push('skrip')
<script>window.DATA_BELI = @json($data);</script>
<script src="{{ asset('js/pembelian.js') }}?v={{ filemtime(public_path('js/pembelian.js')) }}"></script>
@endpush
