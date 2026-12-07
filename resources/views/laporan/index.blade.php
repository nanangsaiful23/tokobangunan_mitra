@extends('layouts.app')

@section('isi')
    @include('laporan._periode')
    @php($omzet = $ringkas->subtotal - $ringkas->diskon)
    <div class="grid grid-4">
        <div class="kartu stat"><div class="label">Penjualan bersih</div><div class="nilai">{{ rupiah($omzet) }}</div><div class="catatan">{{ $ringkas->n }} nota · diskon {{ rupiah($ringkas->diskon) }}</div></div>
        <div class="kartu stat"><div class="label">Harga pokok (HPP)</div><div class="nilai">{{ rupiah($hpp) }}</div><div class="catatan">rata-rata tertimbang per barang</div></div>
        <div class="kartu stat"><div class="label">Laba kotor</div><div class="nilai" style="color:var(--hijau)">{{ rupiah($laba) }}</div><div class="catatan">margin {{ $omzet > 0 ? number_format($laba / $omzet * 100, 1, ',', '.') : 0 }}% · komisi tukang {{ rupiah($ringkas->komisi) }}</div></div>
        <div class="kartu stat"><div class="label">Ongkos kirim ditagih</div><div class="nilai">{{ rupiah($ringkas->ongkir) }}</div><div class="catatan">di luar penjualan barang</div></div>
    </div>

    <div class="grid grid-2">
        <div class="kartu">
            <div class="kepala"><h2>Per kategori barang</h2></div>
            <div class="badan rapat tabel-bungkus">
                <table class="tabel">
                    <thead><tr><th>Kategori</th><th class="angka">Penjualan</th><th class="angka">Laba kotor</th><th class="angka">Margin</th></tr></thead>
                    <tbody>
                    @foreach ($kategori as $k)
                        <tr><td>{{ $k->nama }}</td><td class="angka">{{ rupiah($k->omzet) }}</td><td class="angka">{{ rupiah($k->omzet - $k->hpp) }}</td>
                            <td class="angka">{{ $k->omzet > 0 ? number_format(($k->omzet - $k->hpp) / $k->omzet * 100, 1, ',', '.') : 0 }}%</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div>
            <div class="kartu">
                <div class="kepala"><h2>Per jenis pelanggan</h2></div>
                <div class="badan">
                    @php($tot = max(1, $jenisPelanggan->sum('total')))
                    <div class="bar-h">
                        @foreach (\App\Models\Pelanggan::KATEGORI as $k => $l)
                            @php($r = $jenisPelanggan[$k] ?? null)
                            <div class="baris"><span>{{ $l }} <small class="redup">{{ $r->n ?? 0 }} nota</small></span><span class="angka">{{ rupiah($r->total ?? 0) }}</span>
                                <div class="progress"><div style="width:{{ ($r->total ?? 0) / $tot * 100 }}%"></div></div></div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="kartu">
                <div class="kepala"><h2>Uang masuk</h2><small class="aksi redup">termasuk pelunasan piutang</small></div>
                <div class="badan rapat">
                    <ul class="daftar-ringkas">
                        @foreach ($uangMasuk as $u)
                            <li><div>{{ \App\Models\Pembayaran::METODE[$u->metode] ?? $u->metode }} <small class="redup">{{ $u->n }}×</small></div><div class="kanan tebal">{{ rupiah($u->s) }}</div></li>
                        @endforeach
                        <li><div class="tebal">Total</div><div class="kanan tebal">{{ rupiah($uangMasuk->sum('s')) }}</div></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-21">
        <div class="kartu">
            <div class="kepala"><h2>Harian</h2></div>
            <div class="badan rapat tabel-bungkus">
                <table class="tabel">
                    <thead><tr><th>Tanggal</th><th class="angka">Nota</th><th class="angka">Penjualan barang</th><th class="angka">HPP</th><th class="angka">Laba kotor</th></tr></thead>
                    <tbody>
                    @foreach ($harian->sortByDesc('tgl') as $h)
                        <tr><td>{{ tanggal_id($h->tgl, true) }}</td><td class="angka">{{ $h->nota }}</td><td class="angka">{{ rupiah($h->omzet) }}</td><td class="angka redup">{{ rupiah($h->hpp) }}</td><td class="angka">{{ rupiah($h->omzet - $h->hpp) }}</td></tr>
                    @endforeach
                    </tbody>
                    <tfoot><tr><td>Total</td><td class="angka">{{ $harian->sum('nota') }}</td><td class="angka">{{ rupiah($harian->sum('omzet')) }}</td><td class="angka">{{ rupiah($harian->sum('hpp')) }}</td><td class="angka">{{ rupiah($harian->sum('omzet') - $harian->sum('hpp')) }}</td></tr></tfoot>
                </table>
            </div>
        </div>
        <div class="kartu">
            <div class="kepala"><h2>Pelanggan terbesar</h2></div>
            <div class="badan rapat">
                <ul class="daftar-ringkas">
                    @foreach ($topPelanggan as $t)
                        <li><div><a href="{{ route('pelanggan.show', $t->pelanggan_id) }}">{{ $t->pelanggan->nama }}</a><small class="redup" style="display:block">{{ $t->n }} nota · {{ $t->pelanggan->kategori_label }}</small></div><div class="kanan tebal">{{ rupiah($t->total) }}</div></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endsection
