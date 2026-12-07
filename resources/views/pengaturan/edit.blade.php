@extends('layouts.app')

@section('isi')
    <div class="grid grid-21">
        <form class="kartu" method="post" action="{{ route('pengaturan.update') }}">
            @csrf @method('put')
            <div class="kepala"><h2>Identitas toko & aturan</h2></div>
            <div class="badan">
                <div class="isian"><label>Nama toko</label><input type="text" name="nama_toko" value="{{ old('nama_toko', $p->nama_toko) }}" required></div>
                <div class="baris-form">
                    <div class="isian"><label>Alamat</label><input type="text" name="alamat" value="{{ old('alamat', $p->alamat) }}"></div>
                    <div class="isian"><label>Kota</label><input type="text" name="kota" value="{{ old('kota', $p->kota) }}"></div>
                </div>
                <div class="baris-form">
                    <div class="isian"><label>Telepon / WA</label><input type="text" name="telepon" value="{{ old('telepon', $p->telepon) }}"></div>
                    <div class="isian"><label>Rekening untuk transfer</label><input type="text" name="rekening" value="{{ old('rekening', $p->rekening) }}"></div>
                </div>
                <div class="isian"><label>Catatan di bawah nota</label><textarea name="catatan_nota">{{ old('catatan_nota', $p->catatan_nota) }}</textarea></div>
                <div class="baris-form">
                    <div class="isian"><label>Komisi tukang perantara (%)</label><input type="number" step="0.1" name="persen_komisi" value="{{ old('persen_komisi', $p->persen_komisi) }}"></div>
                    <div class="isian"><label>Batas nego kasir (%)</label><input type="number" step="0.5" name="batas_nego_persen" value="{{ old('batas_nego_persen', $p->batas_nego_persen) }}">
                        <div class="bantu">Kasir boleh menurunkan harga sampai batas ini (dan tidak di bawah HPP). Lebih dari itu perlu login pemilik.</div></div>
                </div>
                <button class="btn utama">Simpan pengaturan</button>
            </div>
        </form>
        <div>
            <div class="kartu">
                <div class="kepala"><h2>Armada pengiriman</h2></div>
                <div class="badan rapat">
                    <ul class="daftar-ringkas">
                        @foreach ($kendaraan as $k)
                            <li><div><b>{{ $k->nama }}</b><small class="redup" style="display:block">{{ $k->nopol }} · {{ $k->kapasitas }}</small></div><div class="kanan">{{ $k->sopir }}</div></li>
                        @endforeach
                    </ul>
                </div>
                <form class="badan" method="post" action="{{ route('pengaturan.kendaraan') }}" style="border-top:1px solid var(--garis)">
                    @csrf
                    <div class="baris-form">
                        <input type="text" name="nama" placeholder="Nama kendaraan" required>
                        <input type="text" name="nopol" placeholder="Nopol" required>
                    </div>
                    <div class="baris-form" style="margin-top:8px">
                        <input type="text" name="kapasitas" placeholder="Kapasitas">
                        <input type="text" name="sopir" placeholder="Sopir">
                    </div>
                    <button class="btn kecil" style="margin-top:8px">+ Tambah kendaraan</button>
                </form>
            </div>
            <div class="kartu">
                <div class="kepala"><h2>Pengguna</h2></div>
                <div class="badan rapat">
                    <ul class="daftar-ringkas">
                        @foreach ($pengguna as $u)
                            <li><div><b>{{ $u->name }}</b><small class="redup" style="display:block">{{ $u->email }}</small></div><div class="kanan">{!! badge($u->peran_label, $u->isPemilik() ? 'oranye' : '') !!}</div></li>
                        @endforeach
                    </ul>
                </div>
                <div class="badan" style="border-top:1px solid var(--garis)">
                    <small class="redup"><b>Hak akses:</b> Pemilik melihat laba, HPP, laporan & pengaturan, boleh nego di bawah batas dan membatalkan transaksi. Kasir & gudang tidak.</small>
                </div>
            </div>
        </div>
    </div>
@endsection
