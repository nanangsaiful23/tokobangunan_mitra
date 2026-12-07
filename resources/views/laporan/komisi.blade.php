@extends('layouts.app')

@section('isi')
    @include('laporan._periode')
    <p class="redup">Tukang/mandor yang membawa pelanggan mendapat komisi {{ qty($toko->persen_komisi) }}% dari nilai barang (diatur di Pengaturan). Pilih tukang perantara di layar kasir.</p>
    <div class="grid grid-2">
        @foreach ($data as $r)
            <div class="kartu">
                <div class="kepala">
                    <h2><a href="{{ route('pelanggan.show', $r->tukang) }}">{{ $r->tukang->nama }}</a></h2>
                    <div class="aksi">
                        @if ($r->belum->isNotEmpty())
                            <form method="post" action="{{ route('laporan.komisi.bayar') }}" data-konfirmasi="Tandai komisi {{ $r->tukang->nama }} sebesar {{ rupiah($r->belum->sum('komisi')) }} sudah dibayar?">
                                @csrf<input type="hidden" name="tukang_id" value="{{ $r->tukang->id }}">
                                <button class="btn kecil hijau">Bayar {{ rupiah($r->belum->sum('komisi')) }}</button>
                            </form>
                        @else
                            {!! badge('Lunas', 'hijau') !!}
                        @endif
                    </div>
                </div>
                <div class="badan" style="display:flex;gap:24px">
                    <div><small class="redup">Pelanggan dibawa</small><div class="tebal">{{ $r->nota->count() }} nota · {{ rupiah($r->nota->sum('total')) }}</div></div>
                    <div><small class="redup">Total komisi</small><div class="tebal">{{ rupiah($r->nota->sum('komisi')) }}</div></div>
                    <div><small class="redup">Belum dibayar</small><div class="tebal" style="color:var(--aksen-tua)">{{ rupiah($r->belum->sum('komisi')) }}</div></div>
                </div>
                @if ($r->belum->isNotEmpty())
                    <div class="badan rapat" style="border-top:1px solid var(--garis)">
                        <ul class="daftar-ringkas">
                            @foreach ($r->belum as $p)
                                <li><div><a href="{{ route('penjualan.show', $p) }}">{{ $p->nama_pelanggan }}</a><small class="redup" style="display:block">{{ $p->nomor }} · {{ tanggal_id($p->tanggal) }} · {{ rupiah($p->total) }}</small></div><div class="kanan">{{ rupiah($p->komisi) }}</div></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@endsection
