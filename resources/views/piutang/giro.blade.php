@extends('layouts.app')

@section('isi')
    <div class="tab">
        <a href="{{ route('piutang.index') }}">Piutang pelanggan</a>
        <a href="{{ route('giro.index') }}" class="aktif">Giro mundur</a>
    </div>
    <div class="grid grid-3">
        @foreach (\App\Models\Giro::STATUS as $k => $l)
            <a class="kartu stat" href="?status={{ $k }}" style="{{ $status === $k ? 'border-color:var(--aksen)' : '' }}">
                <div class="label">{{ $l }}</div>
                <div class="nilai">{{ rupiah($hitung[$k]->s ?? 0) }}</div>
                <div class="catatan">{{ $hitung[$k]->n ?? 0 }} lembar giro</div>
            </a>
        @endforeach
    </div>
    <div class="kartu">
        <div class="kepala"><h2>{{ \App\Models\Giro::STATUS[$status] ?? '' }}</h2><small class="aksi redup">Giro dicatat dari halaman nota → Pembayaran → metode Giro</small></div>
        <div class="badan rapat tabel-bungkus">
            <table class="tabel">
                <thead><tr><th>No. giro</th><th>Pelanggan</th><th>Untuk nota</th><th>Diterima</th><th>Jatuh tempo</th><th class="angka">Nominal</th><th></th></tr></thead>
                <tbody>
                @forelse ($data as $g)
                    <tr>
                        <td><b>{{ $g->bank }}</b> <span class="mono">{{ $g->nomor }}</span></td>
                        <td>{{ $g->pelanggan?->nama }}</td>
                        <td class="mono"><a href="{{ route('penjualan.show', $g->penjualan_id) }}">{{ $g->penjualan->nomor }}</a></td>
                        <td>{{ tanggal_id($g->tanggal_terima) }}</td>
                        <td>{{ tanggal_id($g->jatuh_tempo) }}<span class="sub">{{ $g->status === 'menunggu' ? hari_lalu($g->jatuh_tempo) : 'diproses '.tanggal_id($g->tanggal_proses) }}</span></td>
                        <td class="angka tebal">{{ rupiah($g->nominal) }}</td>
                        <td class="nowrap">
                            @if ($g->status === 'menunggu')
                                <form method="post" action="{{ route('giro.cair', $g) }}" style="display:inline" data-konfirmasi="Giro sudah cair di rekening?">@csrf<button class="btn kecil hijau" @disabled($g->jatuh_tempo->gt(today()))>Cair</button></form>
                                <form method="post" action="{{ route('giro.tolak', $g) }}" style="display:inline" data-konfirmasi="Tandai giro ditolak bank (kosong)?">@csrf<button class="btn kecil bahaya">Ditolak</button></form>
                            @else
                                {!! badge(\App\Models\Giro::STATUS[$g->status], $g->status === 'cair' ? 'hijau' : 'merah') !!}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="kosong">Tidak ada giro.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
