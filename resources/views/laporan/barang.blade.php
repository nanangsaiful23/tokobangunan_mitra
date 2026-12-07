@extends('layouts.app')

@section('isi')
    @include('laporan._periode')
    <div class="kartu">
        <div class="kepala"><h2>{{ $data->count() }} barang terjual</h2>
            <div class="aksi">Urutkan:
                @foreach (['omzet' => 'Penjualan', 'laba' => 'Laba', 'qty' => 'Jumlah'] as $k => $l)
                    <a class="btn kecil {{ $urut === $k ? 'utama' : '' }}" href="{{ request()->fullUrlWithQuery(['urut' => $k]) }}">{{ $l }}</a>
                @endforeach
            </div>
        </div>
        <div class="badan rapat tabel-bungkus">
            <table class="tabel">
                <thead><tr><th>#</th><th>Barang</th><th class="angka">Nota</th><th class="angka">Terjual</th><th class="angka">Penjualan</th><th class="angka">Laba kotor</th><th class="angka">Margin</th><th class="angka">Sisa stok</th></tr></thead>
                <tbody>
                @foreach ($data as $i => $b)
                    <tr data-href="{{ route('barang.show', $b->id) }}">
                        <td class="redup">{{ $i + 1 }}</td>
                        <td><b>{{ $b->nama }}</b><span class="sub">{{ $b->kode }}</span></td>
                        <td class="angka">{{ $b->nota }}</td>
                        <td class="angka">{{ qty($b->qty) }} {{ $b->satuan_dasar }}</td>
                        <td class="angka">{{ rupiah($b->omzet) }}</td>
                        <td class="angka">{{ rupiah($b->laba) }}</td>
                        <td class="angka">{{ $b->omzet > 0 ? number_format($b->laba / $b->omzet * 100, 1, ',', '.') : 0 }}%</td>
                        <td class="angka">{{ qty($b->stok) }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot><tr><td></td><td>Total</td><td></td><td></td><td class="angka">{{ rupiah($data->sum('omzet')) }}</td><td class="angka">{{ rupiah($data->sum('laba')) }}</td><td></td><td></td></tr></tfoot>
            </table>
        </div>
    </div>
@endsection
