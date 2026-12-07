@extends('layouts.app')

@section('isi')
    <form method="post" action="{{ route('pengiriman.store', $p) }}" class="grid grid-21">
        @csrf
        <input type="hidden" name="jenis" value="{{ $jenis }}">
        <div class="kartu">
            <div class="kepala">
                <h2>{{ $jenis === 'kirim' ? 'Buat surat jalan' : 'Catat barang diambil di toko' }}</h2>
                <div class="aksi"><a class="btn kecil" href="?jenis={{ $jenis === 'kirim' ? 'ambil' : 'kirim' }}">Ganti ke {{ $jenis === 'kirim' ? 'diambil di toko' : 'surat jalan' }}</a></div>
            </div>
            <div class="badan" style="padding-bottom:0">
                <p class="redup">Isi jumlah yang <b>{{ $jenis === 'kirim' ? 'dimuat ke kendaraan' : 'diambil pelanggan' }}</b> kali ini. Boleh sebagian — sisanya bisa dikirim/diambil lain waktu.</p>
            </div>
            <div class="badan rapat tabel-bungkus">
                <table class="tabel">
                    <thead><tr><th>Barang</th><th class="angka">Dipesan</th><th class="angka">Sudah keluar</th><th class="angka">Stok gudang</th><th style="width:170px">Keluar sekarang</th></tr></thead>
                    <tbody>
                    @foreach ($p->items as $it)
                        <tr class="{{ $it->sisa_keluar <= 0 ? 'redup' : '' }}">
                            <td>{{ $it->barang->nama }}<span class="sub">{{ $it->barang->lokasi }}</span></td>
                            <td class="angka">{{ qty($it->qty) }} {{ $it->satuan }}</td>
                            <td class="angka">{{ qty($it->qty_keluar) }}</td>
                            <td class="angka">{{ qty($it->barang->stok / $it->isi) }} {{ $it->satuan }}</td>
                            <td>
                                @if ($it->sisa_keluar > 0)
                                    <div style="display:flex;gap:6px;align-items:center">
                                        <input type="text" name="qty[{{ $it->id }}]" value="{{ qty(min($it->sisa_keluar, floor($it->barang->stok / $it->isi * 1000) / 1000)) }}" inputmode="decimal" style="text-align:right">
                                        <small>{{ $it->satuan }}</small>
                                    </div>
                                    <small class="redup">sisa {{ qty($it->sisa_keluar) }}</small>
                                @else
                                    <small class="redup">selesai</small>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="kartu">
            <div class="kepala"><h2>{{ $p->nama_pelanggan }}</h2></div>
            <div class="badan">
                <p class="redup mono">{{ $p->nomor }}{{ $p->proyek ? ' · '.$p->proyek->nama : '' }}</p>
                <div class="isian"><label>Tanggal</label><input type="date" name="tanggal" value="{{ today()->toDateString() }}"></div>
                @if ($jenis === 'kirim')
                    <div class="isian"><label>Kendaraan</label>
                        <select name="kendaraan_id" id="kendaraan">
                            @foreach ($kendaraan as $k)<option value="{{ $k->id }}" data-sopir="{{ $k->sopir }}">{{ $k->nama }} · {{ $k->nopol }} ({{ $k->kapasitas }})</option>@endforeach
                        </select>
                    </div>
                    <div class="isian"><label>Sopir</label><input type="text" name="sopir" id="sopir" value="{{ $kendaraan->first()?->sopir }}"></div>
                    <div class="isian"><label>Alamat tujuan</label><textarea name="alamat">{{ $p->alamat_kirim ?? $p->pelanggan?->alamat }}</textarea></div>
                @else
                    <div class="isian"><label>Diambil oleh</label><input type="text" name="penerima" value="{{ $p->nama_pelanggan }}"></div>
                @endif
                <div class="isian"><label>Catatan</label><input type="text" name="catatan" placeholder="mis. bongkar di samping rumah"></div>
                <button class="btn utama penuh besar">{{ $jenis === 'kirim' ? 'Simpan surat jalan' : 'Simpan pengambilan' }}</button>
                <a href="{{ route('penjualan.show', $p) }}" class="btn penuh" style="margin-top:8px">Batal</a>
            </div>
        </div>
    </form>
@endsection

@push('skrip')
<script>
    const k = document.getElementById('kendaraan');
    if (k) k.addEventListener('change', () => document.getElementById('sopir').value = k.selectedOptions[0].dataset.sopir || '');
</script>
@endpush
