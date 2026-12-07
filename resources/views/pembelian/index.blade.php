@extends('layouts.app')

@section('aksi-atas')
    <a href="{{ route('pembelian.create') }}" class="btn utama">+ Pembelian baru</a>
@endsection

@section('isi')
    <div class="grid grid-3">
        <a class="kartu stat" href="?bayar=belum"><div class="label">Hutang ke supplier</div><div class="nilai">{{ rupiah($hutang->s) }}</div><div class="catatan">{{ $hutang->n }} faktur belum lunas</div></a>
        <div class="kartu stat {{ $jatuhTempo7->s > 0 ? 'peringatan' : '' }}"><div class="label">Jatuh tempo ≤ 7 hari</div><div class="nilai">{{ rupiah($jatuhTempo7->s) }}</div><div class="catatan">{{ $jatuhTempo7->n }} faktur perlu disiapkan dananya</div></div>
        <div class="kartu stat"><div class="label">Pembelian bulan ini</div><div class="nilai">{{ rupiah($bulanIni) }}</div><div class="catatan">nilai faktur termasuk ongkos angkut</div></div>
    </div>
    <div class="kartu">
        <div class="kepala">
            <form class="filter" method="get">
                <select name="supplier"><option value="">Semua supplier</option>@foreach ($supplier as $s)<option value="{{ $s->id }}" @selected(request('supplier') == $s->id)>{{ $s->nama }}</option>@endforeach</select>
                <select name="bayar"><option value="">Semua status</option><option value="belum" @selected(request('bayar') === 'belum')>Belum lunas</option><option value="lunas" @selected(request('bayar') === 'lunas')>Lunas</option></select>
                <button class="btn">Tampilkan</button>
            </form>
        </div>
        <div class="badan rapat tabel-bungkus">
            <table class="tabel">
                <thead><tr><th>Nomor</th><th>Tanggal</th><th>Supplier</th><th>No. faktur</th><th class="angka">Total</th><th class="angka">Sisa hutang</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($data as $p)
                    <tr data-href="{{ route('pembelian.show', $p) }}">
                        <td class="mono">{{ $p->nomor }}</td>
                        <td>{{ tanggal_id($p->tanggal) }}</td>
                        <td>{{ $p->supplier->nama }}<span class="sub">{{ $p->items_count }} jenis barang</span></td>
                        <td class="mono">{{ $p->no_faktur }}</td>
                        <td class="angka">{{ rupiah($p->total) }}</td>
                        <td class="angka">{{ $p->sisa > 0 ? rupiah($p->sisa) : '-' }}</td>
                        <td>{!! badge_bayar($p) !!}@if ($p->sisa > 0 && $p->jatuh_tempo)<span class="sub">tempo {{ tanggal_id($p->jatuh_tempo) }}</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="kosong">Belum ada pembelian.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.halaman', ['p' => $data])
    </div>
@endsection
