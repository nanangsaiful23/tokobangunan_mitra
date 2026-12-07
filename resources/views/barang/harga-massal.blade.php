@extends('layouts.app')

@section('isi')
    <div class="kartu" style="max-width:980px">
        <div class="kepala"><h2>Ubah harga massal</h2><small class="aksi redup">untuk harga pabrik yang naik/turun, misalnya besi atau semen</small></div>
        <div class="badan">
            <form class="filter" method="get">
                <select name="kategori" required>
                    <option value="">Pilih kategori barang</option>
                    @foreach ($kategori as $k)<option value="{{ $k->id }}" @selected(request('kategori') == $k->id)>{{ $k->nama }}</option>@endforeach
                </select>
                <input type="text" name="persen" value="{{ request('persen') }}" placeholder="Persen, mis. 4 atau -2,5" required style="min-width:180px">
                <button class="btn">Lihat pratinjau</button>
            </form>
        </div>
        @if ($pratinjau->isNotEmpty())
            <form method="post" action="{{ route('harga.massal.simpan') }}" data-konfirmasi="Terapkan perubahan harga untuk barang yang dicentang?">
                @csrf
                <input type="hidden" name="persen" value="{{ request('persen') }}">
                <input type="hidden" name="kategori" value="{{ request('kategori') }}">
                <div class="badan rapat tabel-bungkus">
                    <table class="tabel">
                        <thead><tr><th><input type="checkbox" checked onclick="document.querySelectorAll('.cek').forEach(c => c.checked = this.checked)"></th><th>Barang</th><th>Satuan</th><th class="angka">Eceran sekarang</th><th class="angka">Eceran baru</th><th class="angka">Selisih</th></tr></thead>
                        <tbody>
                        @foreach ($pratinjau as $r)
                            <tr>
                                <td><input type="checkbox" class="cek" name="satuan[]" value="{{ $r->s->id }}" checked></td>
                                <td>{{ $r->s->barang->nama }}<span class="sub">{{ $r->s->barang->kode }}</span></td>
                                <td>{{ $r->s->nama }}</td>
                                <td class="angka">{{ rupiah($r->lama) }}</td>
                                <td class="angka tebal">{{ rupiah($r->baru) }}</td>
                                <td class="angka" style="color:{{ $r->baru >= $r->lama ? 'var(--merah)' : 'var(--hijau)' }}">{{ $r->baru >= $r->lama ? '+' : '' }}{{ rupiah($r->baru - $r->lama) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="badan"><button class="btn utama">Terapkan {{ $persen > 0 ? 'kenaikan' : 'penurunan' }} {{ qty(abs($persen)) }}% ke semua lapis harga</button>
                    <small class="redup" style="margin-left:8px">Harga dibulatkan ke Rp 50 / 100 / 500 terdekat.</small></div>
            </form>
        @endif
    </div>
@endsection
