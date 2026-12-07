@extends('layouts.app')

@section('aksi-atas')
    <small class="redup no-print" style="margin-right:6px">Cari barang: ketik nama / kode / merek · ↑↓ pilih · Enter tambah</small>
@endsection

@section('isi')
<div class="kasir" id="kasir">
    {{-- kiri: cari barang --}}
    <div class="cari-wrap">
        <div class="kartu">
            <div class="badan" style="padding-bottom:6px">
                <input type="search" class="cari" id="cari" placeholder="Cari barang… contoh: semen gresik, besi 10, nym 2x1,5, keramik roman" autocomplete="off" autofocus>
                <div class="chip-kat" id="chip-kat"></div>
            </div>
            <div class="hasil" id="hasil"></div>
        </div>
    </div>

    {{-- kanan: keranjang --}}
    <div class="kartu">
        <div class="badan" style="padding-bottom:10px">
            <div class="baris-form" style="grid-template-columns: 1fr">
                <div>
                    <label for="pelanggan">Pelanggan</label>
                    <select id="pelanggan"></select>
                    <div class="bantu" id="info-pelanggan"></div>
                </div>
            </div>
            <div class="baris-form" style="margin-top:8px">
                <div id="wrap-proyek" hidden>
                    <label for="proyek">Proyek</label>
                    <select id="proyek"></select>
                </div>
                <div>
                    <label for="tukang">Tukang perantara <small class="redup">(komisi)</small></label>
                    <select id="tukang"><option value="">— tidak ada —</option></select>
                </div>
            </div>
        </div>

        <div class="keranjang" id="keranjang"></div>

        <div class="ringkasan">
            <div class="brs"><span>Subtotal</span><b id="subtotal">Rp 0</b></div>
            <div class="brs"><span>Diskon nota</span><input type="text" id="diskon" inputmode="numeric" data-rupiah placeholder="0"></div>
            <div class="brs"><span>Ongkos kirim</span><input type="text" id="ongkir" inputmode="numeric" data-rupiah placeholder="0"></div>
            <div class="brs" style="border-top:1px solid var(--garis);margin-top:6px;padding-top:8px"><span class="tebal">TOTAL</span><span class="total" id="total">Rp 0</span></div>
        </div>

        <div class="badan" style="border-top:1px solid var(--garis)">
            <label>Pengambilan barang</label>
            <div class="pilihan" id="cara">
                <label><input type="radio" name="cara" value="ambil" checked><span>Diambil sekarang</span></label>
                <label><input type="radio" name="cara" value="kirim"><span>Dikirim</span></label>
                <label><input type="radio" name="cara" value="titip"><span>Titip / ambil bertahap</span></label>
            </div>
            <div class="isian" id="wrap-alamat" hidden style="margin-top:8px">
                <label for="alamat">Alamat kirim</label>
                <input type="text" id="alamat" placeholder="Alamat lokasi pengiriman">
            </div>

            <label style="margin-top:12px">Pembayaran</label>
            <div class="pilihan" id="metode">
                <label><input type="radio" name="metode" value="tunai" checked><span>Tunai</span></label>
                <label><input type="radio" name="metode" value="transfer"><span>Transfer</span></label>
                <label><input type="radio" name="metode" value="qris"><span>QRIS</span></label>
                <label><input type="radio" name="metode" value="tempo"><span>Tempo / Bon</span></label>
            </div>
            <div id="wrap-tunai" class="baris-form" style="margin-top:8px">
                <div><label for="uang">Uang diterima</label><input type="text" id="uang" inputmode="numeric" data-rupiah placeholder="0"></div>
                <div><label>Kembalian</label><div class="kembalian" id="kembalian">Rp 0</div></div>
            </div>
            <div id="wrap-tempo" class="baris-form" style="margin-top:8px" hidden>
                <div><label for="dp">Uang muka (DP)</label><input type="text" id="dp" inputmode="numeric" data-rupiah placeholder="0"></div>
                <div><label for="jatuh_tempo">Jatuh tempo</label><input type="date" id="jatuh_tempo"></div>
            </div>
            <div class="bantu" id="info-tempo" style="margin-top:4px"></div>

            <div class="isian" style="margin-top:10px">
                <label for="catatan">Catatan <small class="redup">(opsional)</small></label>
                <input type="text" id="catatan" placeholder="contoh: kirim sebelum jam 10, hubungi mandor">
            </div>

            <div id="pesan-error" class="flash gagal" hidden></div>

            <div style="display:grid;grid-template-columns:1fr 1.4fr;gap:8px">
                <button class="btn" type="button" id="btn-penawaran">Simpan sebagai penawaran</button>
                <button class="btn utama besar" type="button" id="btn-simpan">Simpan transaksi</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('skrip')
<script>window.DATA_KASIR = @json($data);</script>
<script src="{{ asset('js/kasir.js') }}?v={{ filemtime(public_path('js/kasir.js')) }}"></script>
@endpush
