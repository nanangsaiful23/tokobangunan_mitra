@extends('layouts.app')

@section('isi')
    <form method="post" action="{{ $p->exists ? route('pelanggan.update', $p) : route('pelanggan.store') }}" class="kartu" style="max-width:760px">
        @csrf
        @if ($p->exists) @method('put') @endif
        <div class="kepala"><h2>{{ $p->exists ? 'Ubah data '.$p->nama : 'Pelanggan baru' }}</h2></div>
        <div class="badan">
            <div class="isian"><label>Nama pelanggan / perusahaan</label><input type="text" name="nama" value="{{ old('nama', $p->nama) }}" required placeholder="mis. CV Maju Bersama, Pak Budi (Tukang)"></div>
            <div class="isian">
                <label>Jenis pelanggan (menentukan daftar harga)</label>
                <div class="pilihan">
                    @foreach (\App\Models\Pelanggan::KATEGORI as $k => $l)
                        <label><input type="radio" name="kategori" value="{{ $k }}" @checked(old('kategori', $p->kategori) === $k)><span>{{ $l }}</span></label>
                    @endforeach
                </div>
            </div>
            <div class="baris-form">
                <div class="isian"><label>Telepon / WA</label><input type="text" name="telepon" value="{{ old('telepon', $p->telepon) }}"></div>
                <div class="isian"><label>Limit kredit (Rp)</label><input type="text" name="limit_kredit" data-rupiah value="{{ old('limit_kredit', $p->limit_kredit ? number_format($p->limit_kredit, 0, ',', '.') : '') }}" placeholder="0 = tidak boleh tempo"></div>
                <div class="isian"><label>Tempo (hari)</label><input type="number" name="tempo_hari" value="{{ old('tempo_hari', $p->tempo_hari ?? 0) }}" min="0"></div>
            </div>
            <div class="isian"><label>Alamat</label><input type="text" name="alamat" value="{{ old('alamat', $p->alamat) }}"></div>
            <div class="isian"><label>Catatan</label><input type="text" name="catatan" value="{{ old('catatan', $p->catatan) }}" placeholder="mis. kontak site manager, kebiasaan bayar"></div>
            <button class="btn utama">Simpan</button>
            <a href="{{ $p->exists ? route('pelanggan.show', $p) : route('pelanggan.index') }}" class="btn">Batal</a>
        </div>
    </form>
@endsection
