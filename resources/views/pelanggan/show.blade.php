@extends('layouts.app')

@section('aksi-atas')
    <a href="{{ route('pelanggan.edit', $p) }}" class="btn">Ubah data</a>
    <a href="{{ route('kasir', ['pelanggan' => $p->id]) }}" class="btn utama">+ Transaksi untuk pelanggan ini</a>
@endsection

@section('isi')
    <div class="grid grid-4">
        <div class="kartu stat"><div class="label">Total belanja</div><div class="nilai">{{ rupiah($statistik['total']) }}</div><div class="catatan">{{ $statistik['nota'] }} nota sejak {{ tanggal_id($statistik['pertama']) }}</div></div>
        <div class="kartu stat {{ $statistik['terlambat'] > 0 ? 'peringatan' : '' }}"><div class="label">Piutang berjalan</div><div class="nilai">{{ rupiah($statistik['piutang']) }}</div><div class="catatan">{{ $statistik['terlambat'] > 0 ? 'lewat jatuh tempo '.rupiah($statistik['terlambat']) : 'tidak ada yang terlambat' }}</div></div>
        <div class="kartu stat"><div class="label">Limit kredit</div><div class="nilai">{{ $p->limit_kredit > 0 ? rupiah($p->limit_kredit) : 'Tunai' }}</div>
            <div class="catatan">@if ($p->limit_kredit > 0) sisa limit {{ rupiah(max(0, $p->limit_kredit - $statistik['piutang'])) }} · tempo {{ $p->tempo_hari }} hari @else tidak ada fasilitas tempo @endif</div></div>
        <div class="kartu stat"><div class="label">Jenis harga</div><div class="nilai" style="font-size:18px">{{ $p->kategori_label }}</div><div class="catatan">{{ $p->kode }}</div></div>
    </div>

    <div class="grid grid-12">
        <div>
            <div class="kartu">
                <div class="kepala"><h2>Kontak</h2></div>
                <div class="badan">
                    <dl class="info-list">
                        <dt>Telepon</dt><dd>{{ $p->telepon ?? '-' }} @if (wa_link($p->telepon))<a target="_blank" href="{{ wa_link($p->telepon) }}">WA</a>@endif</dd>
                        <dt>Alamat</dt><dd>{{ $p->alamat ?? '-' }}</dd>
                        @if ($p->catatan)<dt>Catatan</dt><dd>{{ $p->catatan }}</dd>@endif
                    </dl>
                </div>
            </div>
            <div class="kartu">
                <div class="kepala"><h2>Proyek</h2></div>
                <div class="badan rapat">
                    <ul class="daftar-ringkas">
                        @forelse ($p->proyek as $r)
                            <li><div><b>{{ $r->nama }}</b><small class="redup" style="display:block">{{ $r->alamat }}</small></div>
                                <div class="kanan">{{ rupiah($proyekNilai[$r->id]->total ?? 0) }}<small class="redup" style="display:block">{{ $proyekNilai[$r->id]->n ?? 0 }} nota</small></div></li>
                        @empty
                            <li class="kosong">Belum ada proyek.</li>
                        @endforelse
                    </ul>
                </div>
                <div class="badan" style="border-top:1px solid var(--garis)">
                    <form method="post" action="{{ route('pelanggan.proyek', $p) }}">
                        @csrf
                        <div class="isian"><input type="text" name="nama" placeholder="Nama proyek baru, mis. Renovasi Rumah Jl. Kaliurang" required></div>
                        <div class="isian"><input type="text" name="alamat" placeholder="Alamat lokasi proyek (untuk surat jalan)"></div>
                        <button class="btn kecil">+ Tambah proyek</button>
                    </form>
                </div>
            </div>
            @if ($perantara->isNotEmpty())
                <div class="kartu">
                    <div class="kepala"><h2>Membawa pelanggan (komisi)</h2></div>
                    <div class="badan rapat">
                        <ul class="daftar-ringkas">
                            @foreach ($perantara as $x)
                                <li><div><a href="{{ route('penjualan.show', $x) }}">{{ $x->nama_pelanggan }}</a><small class="redup" style="display:block">{{ $x->nomor }} · {{ tanggal_id($x->tanggal) }}</small></div>
                                    <div class="kanan">{{ rupiah($x->komisi) }}<br>{!! $x->komisi_dibayar_at ? badge('dibayar', 'hijau') : badge('belum', 'oranye') !!}</div></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </div>

        <div class="kartu">
            <div class="kepala"><h2>Riwayat transaksi</h2></div>
            <div class="badan rapat tabel-bungkus">
                <table class="tabel">
                    <thead><tr><th>Nomor</th><th>Tanggal</th><th>Proyek</th><th class="angka">Total</th><th class="angka">Sisa</th><th>Bayar</th><th>Barang</th></tr></thead>
                    <tbody>
                    @forelse ($penjualan as $x)
                        <tr data-href="{{ route('penjualan.show', $x) }}" class="{{ $x->is_batal ? 'redup' : '' }}">
                            <td class="mono">{{ $x->nomor }}</td>
                            <td class="nowrap">{{ tanggal_id($x->tanggal) }}</td>
                            <td>{{ $x->proyek?->nama ?? '-' }}</td>
                            <td class="angka">{{ rupiah($x->total) }}</td>
                            <td class="angka">{{ $x->sisa > 0 && ! $x->is_penawaran && ! $x->is_batal ? rupiah($x->sisa) : '-' }}</td>
                            <td>{!! badge_bayar($x) !!}</td>
                            <td>{!! $x->is_penawaran || $x->is_batal ? '' : badge_kirim($x->status_kirim, $x->cara_ambil) !!}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="kosong">Belum ada transaksi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @include('partials.halaman', ['p' => $penjualan])
        </div>
    </div>
@endsection
