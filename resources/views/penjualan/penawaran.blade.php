@extends('layouts.app')

@section('aksi-atas')
    <a href="{{ route('kasir') }}" class="btn utama">+ Buat penawaran</a>
@endsection

@section('isi')
    <div class="flash sukses" style="background:#fff;border-color:var(--garis);color:var(--teks)">
        Penawaran harga (quotation) dibuat dari layar <b>Kasir</b> → tombol <b>"Simpan sebagai penawaran"</b>.
        Stok belum berkurang. Saat pelanggan setuju, buka penawarannya lalu klik <b>"Setujui jadi penjualan"</b>.
    </div>
    <div class="kartu">
        <div class="badan rapat tabel-bungkus">
            <table class="tabel">
                <thead><tr><th>Nomor</th><th>Tanggal</th><th>Pelanggan / Proyek</th><th class="angka">Nilai</th><th>Berlaku sampai</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($data as $p)
                    <tr data-href="{{ route('penjualan.show', $p) }}">
                        <td class="mono">{{ $p->nomor }}</td>
                        <td>{{ tanggal_id($p->tanggal) }}</td>
                        <td>{{ $p->nama_pelanggan }}<span class="sub">{{ $p->proyek?->nama }}</span></td>
                        <td class="angka">{{ rupiah($p->total) }}</td>
                        <td>{{ tanggal_id($p->berlaku_sampai) }}<span class="sub">{{ hari_lalu($p->berlaku_sampai) }}</span></td>
                        <td>{!! badge_bayar($p) !!}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="kosong">Belum ada penawaran.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.halaman', ['p' => $data])
    </div>
@endsection
