@extends('layouts.app')

@section('isi')
    <form method="post" action="{{ $b->exists ? route('barang.update', $b) : route('barang.store') }}">
        @csrf
        @if ($b->exists) @method('put') @endif
        <div class="grid grid-12">
            <div class="kartu">
                <div class="kepala"><h2>Data barang</h2></div>
                <div class="badan">
                    <div class="baris-form">
                        <div class="isian"><label>Kode</label><input type="text" name="kode" value="{{ old('kode', $b->kode) }}" required placeholder="SMN-009"></div>
                        <div class="isian"><label>Kategori</label>
                            <select name="kategori_barang_id">@foreach ($kategori as $k)<option value="{{ $k->id }}" @selected(old('kategori_barang_id', $b->kategori_barang_id) == $k->id)>{{ $k->nama }}</option>@endforeach</select></div>
                    </div>
                    <div class="isian"><label>Nama barang</label><input type="text" name="nama" value="{{ old('nama', $b->nama) }}" required placeholder="mis. Semen Gresik PCC 40 kg"></div>
                    <div class="baris-form">
                        <div class="isian"><label>Merek</label><input type="text" name="merek" value="{{ old('merek', $b->merek) }}"></div>
                        <div class="isian"><label>Satuan dasar (stok)</label><input type="text" name="satuan_dasar" value="{{ old('satuan_dasar', $b->satuan_dasar) }}" required placeholder="sak / batang / meter / kg"></div>
                    </div>
                    <div class="baris-form">
                        <div class="isian"><label>Stok minimum</label><input type="text" name="stok_minimum" value="{{ old('stok_minimum', $b->exists ? qty($b->stok_minimum) : '') }}" inputmode="decimal"></div>
                        <div class="isian"><label>Lokasi simpan</label><input type="text" name="lokasi" value="{{ old('lokasi', $b->lokasi) }}" placeholder="Gudang A / Rak 3 / Halaman"></div>
                    </div>
                    <div class="baris-form">
                        <div class="isian"><label>HPP per satuan dasar</label><input type="text" name="harga_pokok" data-rupiah value="{{ old('harga_pokok', $b->harga_pokok ? number_format($b->harga_pokok, 0, ',', '.') : '') }}">
                            <div class="bantu">diperbarui otomatis tiap pembelian</div></div>
                        @unless ($b->exists)
                            <div class="isian"><label>Stok awal</label><input type="text" name="stok_awal" inputmode="decimal" placeholder="0"></div>
                        @endunless
                    </div>
                    <div class="isian"><label>Keterangan</label><input type="text" name="keterangan" value="{{ old('keterangan', $b->keterangan) }}" placeholder="mis. 1 dus = 6 keping = 0,96 m²"></div>
                    <label style="display:flex;gap:6px;align-items:center;font-weight:500"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $b->aktif))> Barang aktif dijual</label>
                    <label style="display:flex;gap:6px;align-items:center;font-weight:500;margin-top:6px"><input type="checkbox" name="cek_harian" value="1" @checked(old('cek_harian', $b->cek_harian))> Fast moving — masuk daftar cek stok tutup toko</label>
                </div>
            </div>
            <div class="kartu">
                <div class="kepala"><h2>Satuan jual & harga</h2><small class="aksi redup">isi = berapa satuan dasar dalam 1 satuan ini (boleh desimal)</small></div>
                <div class="badan rapat tabel-bungkus">
                    <table class="tabel" id="tabel-satuan">
                        <thead><tr><th>Utama</th><th>Satuan</th><th>Isi</th><th>Eceran</th><th>Tukang</th><th>Proyek</th><th>Grosir</th><th></th></tr></thead>
                        <tbody>
                        @foreach (old('satuan', $satuan->map(fn ($s) => ['id' => $s->id, 'nama' => $s->nama, 'isi' => qty($s->isi),
                            'harga_umum' => $s->harga_umum ? number_format($s->harga_umum, 0, ',', '.') : '', 'harga_tukang' => $s->harga_tukang ? number_format($s->harga_tukang, 0, ',', '.') : '',
                            'harga_proyek' => $s->harga_proyek ? number_format($s->harga_proyek, 0, ',', '.') : '', 'harga_grosir' => $s->harga_grosir ? number_format($s->harga_grosir, 0, ',', '.') : '', 'utama' => $s->utama])->all()) as $i => $s)
                            <tr>
                                <td><input type="radio" name="utama" value="{{ $i }}" @checked($s['utama'] ?? false)><input type="hidden" name="satuan[{{ $i }}][id]" value="{{ $s['id'] ?? '' }}"></td>
                                <td><input type="text" name="satuan[{{ $i }}][nama]" value="{{ $s['nama'] ?? '' }}" style="width:90px" placeholder="sak"></td>
                                <td><input type="text" name="satuan[{{ $i }}][isi]" value="{{ $s['isi'] ?? 1 }}" style="width:70px" inputmode="decimal"></td>
                                @foreach (['umum', 'tukang', 'proyek', 'grosir'] as $k)
                                    <td><input type="text" name="satuan[{{ $i }}][harga_{{ $k }}]" value="{{ $s['harga_'.$k] ?? '' }}" data-rupiah style="width:110px;text-align:right"></td>
                                @endforeach
                                <td><button type="button" class="btn kecil bahaya hapus-satuan">×</button></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="badan">
                    <button type="button" class="btn kecil" id="tambah-satuan">+ Tambah satuan</button>
                    <p class="bantu redup" style="margin-top:8px">Contoh: kabel dasar <b>meter</b>, satuan <b>roll</b> isi 50. Paku dasar <b>kg</b>, satuan <b>ons</b> isi 0,1. Pasir dasar <b>m³</b>, satuan <b>pick up</b> isi 1,5. Harga tukang/proyek/grosir kosong = sama dengan eceran.</p>
                </div>
            </div>
        </div>
        <div style="margin-top:16px">
            <button class="btn utama besar">Simpan barang</button>
            <a href="{{ $b->exists ? route('barang.show', $b) : route('barang.index') }}" class="btn besar">Batal</a>
        </div>
    </form>
@endsection

@push('skrip')
<script>
    (function () {
        const tbody = document.querySelector('#tabel-satuan tbody');
        document.getElementById('tambah-satuan').addEventListener('click', function () {
            const i = Date.now();
            const tr = tbody.rows[0].cloneNode(true);
            tr.querySelectorAll('input').forEach(function (inp) {
                inp.name = inp.name.replace(/satuan\[\d+\]/, 'satuan[' + i + ']');
                if (inp.type === 'radio') { inp.value = tbody.rows.length; inp.checked = false; } else inp.value = inp.name.endsWith('[isi]') ? '1' : '';
            });
            tbody.appendChild(tr);
        });
        tbody.addEventListener('click', function (e) {
            if (e.target.closest('.hapus-satuan') && tbody.rows.length > 1) e.target.closest('tr').remove();
            Array.from(tbody.rows).forEach(function (r, idx) { r.querySelector('input[type=radio]').value = idx; });
        });
    })();
</script>
@endpush
