@extends('layouts.app')

@section('aksi-atas')
    <a href="{{ route('barang.edit', $b) }}" class="btn">Ubah barang & harga</a>
@endsection

@section('isi')
    @php($pemilik = auth()->user()->isPemilik())
    <div class="grid grid-4">
        <div class="kartu stat {{ $b->menipis ? 'peringatan' : '' }}"><div class="label">Stok fisik di gudang</div><div class="nilai">{{ qty($b->stok) }} {{ $b->satuan_dasar }}</div><div class="catatan">{{ $b->uraiStok() }} · minimum {{ qty($b->stok_minimum) }}</div></div>
        <div class="kartu stat"><div class="label">Sudah dibeli, belum keluar</div><div class="nilai">{{ qty($dipesan) }} {{ $b->satuan_dasar }}</div><div class="catatan">titipan & pesanan kirim bertahap</div></div>
        <div class="kartu stat"><div class="label">Bebas dijual</div><div class="nilai">{{ qty($b->stok - $dipesan) }} {{ $b->satuan_dasar }}</div><div class="catatan">stok fisik − sudah dipesan</div></div>
        <div class="kartu stat"><div class="label">Terjual 30 hari</div><div class="nilai">{{ qty($terjual30->qty) }} {{ $b->satuan_dasar }}</div>
            <div class="catatan">{{ rupiah($terjual30->omzet) }}@if ($pemilik && $terjual30->omzet > 0) · laba {{ rupiah($terjual30->omzet - $terjual30->hpp) }} ({{ number_format(($terjual30->omzet - $terjual30->hpp) / $terjual30->omzet * 100, 1, ',', '.') }}%)@endif</div></div>
    </div>

    <div class="grid grid-21">
        <div class="kartu">
            <div class="kepala"><h2>Satuan & daftar harga</h2><small class="aksi redup">harga otomatis mengikuti jenis pelanggan di kasir</small></div>
            <div class="badan rapat tabel-bungkus">
                <table class="tabel">
                    <thead><tr><th>Satuan</th><th class="angka">Isi</th>@foreach (\App\Http\Controllers\BarangController::KOLOM_HARGA as $l)<th class="angka">{{ $l }}</th>@endforeach @if ($pemilik)<th class="angka">HPP</th><th class="angka">Margin eceran</th>@endif</tr></thead>
                    <tbody>
                    @foreach ($b->satuan as $s)
                        <tr>
                            <td><b>{{ $s->nama }}</b> @if ($s->utama)<span class="badge">utama</span>@endif</td>
                            <td class="angka">{{ qty($s->isi) }} {{ $b->satuan_dasar }}</td>
                            @foreach (array_keys(\App\Http\Controllers\BarangController::KOLOM_HARGA) as $k)<td class="angka">{{ rupiah($s->harga($k)) }}</td>@endforeach
                            @if ($pemilik)
                                @php($hpp = $b->harga_pokok * $s->isi)
                                <td class="angka redup">{{ rupiah($hpp) }}</td>
                                <td class="angka">{{ $s->harga_umum > 0 ? number_format(($s->harga_umum - $hpp) / $s->harga_umum * 100, 1, ',', '.') : 0 }}%</td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="badan" style="border-top:1px solid var(--garis)">
                <dl class="info-list">
                    <dt>Kode</dt><dd class="mono">{{ $b->kode }}</dd>
                    <dt>Kategori</dt><dd>{{ $b->kategori->nama }}</dd>
                    <dt>Merek</dt><dd>{{ $b->merek ?? '-' }}</dd>
                    <dt>Lokasi simpan</dt><dd>{{ $b->lokasi ?? '-' }}</dd>
                    @if ($b->keterangan)<dt>Keterangan</dt><dd>{{ $b->keterangan }}</dd>@endif
                </dl>
            </div>
        </div>
        <div>
            <div class="kartu">
                <div class="kepala"><h2>Stok opname</h2></div>
                <div class="badan">
                    <form method="post" action="{{ route('barang.opname', $b) }}" data-konfirmasi="Simpan hasil hitung stok? Selisih akan tercatat di kartu stok.">
                        @csrf
                        <div class="isian"><label>Hasil hitung fisik ({{ $b->satuan_dasar }})</label><input type="text" name="stok_fisik" inputmode="decimal" placeholder="tercatat {{ qty($b->stok) }}"></div>
                        <div class="isian"><input type="text" name="keterangan" placeholder="Alasan selisih, mis. pecah / susut / rusak"></div>
                        <button class="btn penuh">Simpan penyesuaian</button>
                    </form>
                </div>
            </div>
            <div class="kartu">
                <div class="kepala"><h2>Pembeli terbanyak 90 hari</h2></div>
                <div class="badan rapat">
                    <ul class="daftar-ringkas">
                        @forelse ($pembeli as $x)
                            <li><div>{{ $x->nama }}</div><div class="kanan">{{ qty($x->qty) }} {{ $b->satuan_dasar }}<small class="redup" style="display:block">{{ rupiah($x->omzet) }}</small></div></li>
                        @empty
                            <li class="kosong">Belum ada penjualan.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="kartu">
        <div class="kepala"><h2>Kartu stok</h2><small class="aksi redup">semua barang masuk & keluar, dalam {{ $b->satuan_dasar }}</small></div>
        <div class="badan rapat tabel-bungkus">
            <table class="tabel">
                <thead><tr><th>Waktu</th><th>Jenis</th><th>Referensi</th><th>Keterangan</th><th class="angka">Masuk</th><th class="angka">Keluar</th><th class="angka">Saldo</th><th>Oleh</th></tr></thead>
                <tbody>
                @foreach ($mutasi as $m)
                    <tr>
                        <td class="nowrap">{{ tanggal_id($m->tanggal, false, true) }}</td>
                        <td>{!! badge(\App\Models\MutasiStok::JENIS[$m->jenis] ?? $m->jenis, ['masuk' => 'hijau', 'saldo_awal' => 'hijau', 'keluar' => 'oranye', 'penyesuaian' => 'kuning'][$m->jenis] ?? '') !!}</td>
                        <td class="mono">{{ $m->referensi }}</td>
                        <td>{{ $m->keterangan }}</td>
                        <td class="angka">{{ $m->qty > 0 ? qty($m->qty) : '' }}</td>
                        <td class="angka">{{ $m->qty < 0 ? qty(-$m->qty) : '' }}</td>
                        <td class="angka tebal">{{ qty($m->stok_akhir) }}</td>
                        <td><small>{{ $m->user?->name }}</small></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.halaman', ['p' => $mutasi])
    </div>
@endsection
