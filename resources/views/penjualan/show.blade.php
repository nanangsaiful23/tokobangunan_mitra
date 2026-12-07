@extends('layouts.app')

@section('aksi-atas')
    <a href="{{ route('penjualan.cetak', $p) }}" target="_blank" class="btn">🖶 Cetak {{ $p->is_penawaran ? 'penawaran' : 'nota' }}</a>
    @unless ($p->is_penawaran)
        <a href="{{ route('penjualan.cetak', $p) }}?ukuran=struk" target="_blank" class="btn">Struk 80 mm</a>
    @endunless
    <a href="{{ route('kasir') }}" class="btn utama">+ Transaksi baru</a>
@endsection

@section('isi')
    @php($pemilik = auth()->user()->isPemilik())
    @php($sisaKeluar = $p->items->sum('sisa_keluar'))
    @php($giroMenunggu = $p->giro->where('status', 'menunggu')->sum('nominal'))

    @if ($p->is_batal)
        <div class="flash gagal"><b>Transaksi dibatalkan</b> {{ tanggal_id($p->batal_at, false, true) }} — {{ $p->alasan_batal }}</div>
    @endif

    <div class="grid grid-21">
        <div>
            <div class="kartu">
                <div class="kepala">
                    <h2>{{ $p->nama_pelanggan }}</h2>
                    {!! badge_bayar($p) !!}
                    @if (! $p->is_penawaran && ! $p->is_batal) {!! badge_kirim($p->status_kirim, $p->cara_ambil) !!} @endif
                    <div class="aksi">
                        @if ($p->pelanggan?->telepon)
                            @php($pesanWa = $p->sisa > 0 && ! $p->is_penawaran
                                ? "Yth. {$p->nama_pelanggan}, kami dari {$toko->nama_toko} mengingatkan tagihan nota {$p->nomor} sebesar ".rupiah($p->sisa).($p->jatuh_tempo ? ' jatuh tempo '.tanggal_id($p->jatuh_tempo) : '').'. Pembayaran dapat ditransfer ke '.$toko->rekening.'. Terima kasih.'
                                : "Yth. {$p->nama_pelanggan}, berikut ".($p->is_penawaran ? 'penawaran harga' : 'nota')." {$p->nomor} dari {$toko->nama_toko} senilai ".rupiah($p->total).'. Terima kasih.')
                            <a class="btn kecil" target="_blank" href="{{ wa_link($p->pelanggan->telepon, $pesanWa) }}">WhatsApp</a>
                        @endif
                    </div>
                </div>
                <div class="badan">
                    <dl class="info-list">
                        <dt>Nomor</dt><dd class="mono">{{ $p->nomor }} @if ($p->nomor_penawaran)<small class="redup">(dari penawaran {{ $p->nomor_penawaran }})</small>@endif</dd>
                        <dt>Tanggal</dt><dd>{{ tanggal_id($p->tanggal, true, true) }} · kasir {{ $p->user?->name }}</dd>
                        @if ($p->pelanggan)
                            <dt>Pelanggan</dt><dd><a href="{{ route('pelanggan.show', $p->pelanggan) }}">{{ $p->pelanggan->nama }}</a> · {{ $p->pelanggan->kategori_label }} · {{ $p->pelanggan->telepon }}</dd>
                        @endif
                        @if ($p->proyek)<dt>Proyek</dt><dd>{{ $p->proyek->nama }}</dd>@endif
                        <dt>Harga</dt><dd>Daftar harga {{ \App\Models\Pelanggan::KATEGORI[$p->kategori_harga] ?? $p->kategori_harga }}</dd>
                        <dt>Pengambilan</dt><dd>{{ \App\Models\Penjualan::CARA_AMBIL[$p->cara_ambil] }}@if ($p->alamat_kirim) — {{ $p->alamat_kirim }}@endif</dd>
                        @if ($p->tukang)<dt>Tukang perantara</dt><dd>{{ $p->tukang->nama }} · komisi {{ rupiah($p->komisi) }} ({{ qty($p->persen_komisi) }}%) {!! $p->komisi_dibayar_at ? badge('sudah dibayar', 'hijau') : badge('belum dibayar', 'oranye') !!}</dd>@endif
                        @if ($p->is_penawaran)<dt>Berlaku sampai</dt><dd>{{ tanggal_id($p->berlaku_sampai) }} ({{ hari_lalu($p->berlaku_sampai) }})</dd>@endif
                        @if ($p->jatuh_tempo && ! $p->is_penawaran)<dt>Jatuh tempo</dt><dd>{{ tanggal_id($p->jatuh_tempo) }} ({{ hari_lalu($p->jatuh_tempo) }})</dd>@endif
                        @if ($p->catatan)<dt>Catatan</dt><dd>{{ $p->catatan }}</dd>@endif
                    </dl>
                </div>
            </div>

            <div class="kartu">
                <div class="kepala"><h2>Barang</h2></div>
                <div class="badan rapat tabel-bungkus">
                    <table class="tabel">
                        <thead><tr><th>Barang</th><th class="angka">Jumlah</th><th class="angka">Harga</th><th class="angka">Subtotal</th>@unless ($p->is_penawaran)<th class="angka">Sudah keluar</th>@endunless</tr></thead>
                        <tbody>
                        @foreach ($p->items as $it)
                            <tr>
                                <td><a href="{{ route('barang.show', $it->barang_id) }}">{{ $it->barang->nama }}</a><span class="sub">{{ $it->barang->kode }}@if ($it->isi != 1) · 1 {{ $it->satuan }} = {{ qty($it->isi) }} {{ $it->barang->satuan_dasar }}@endif</span></td>
                                <td class="angka">{{ qty($it->qty) }} {{ $it->satuan }}</td>
                                <td class="angka">
                                    @if ($it->dinego)<span class="sub" style="text-decoration:line-through">{{ rupiah($it->harga_normal) }}</span>@endif
                                    {{ rupiah($it->harga) }}
                                    @if ($it->dinego && $pemilik)<span class="sub">nego −{{ number_format((1 - $it->harga / $it->harga_normal) * 100, 1, ',', '.') }}%</span>@endif
                                </td>
                                <td class="angka">{{ rupiah($it->subtotal) }}</td>
                                @unless ($p->is_penawaran)
                                    <td class="angka">{{ qty($it->qty_keluar) }} / {{ qty($it->qty) }}
                                        @if ($it->sisa_keluar > 0)<span class="sub" style="color:var(--aksen-tua)">sisa {{ qty($it->sisa_keluar) }} {{ $it->satuan }}</span>@endif
                                    </td>
                                @endunless
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                            <tr><td colspan="3">Subtotal</td><td class="angka">{{ rupiah($p->subtotal) }}</td>@unless ($p->is_penawaran)<td></td>@endunless</tr>
                            @if ($p->diskon > 0)<tr><td colspan="3">Diskon</td><td class="angka">−{{ rupiah($p->diskon) }}</td>@unless ($p->is_penawaran)<td></td>@endunless</tr>@endif
                            @if ($p->ongkir > 0)<tr><td colspan="3">Ongkos kirim</td><td class="angka">{{ rupiah($p->ongkir) }}</td>@unless ($p->is_penawaran)<td></td>@endunless</tr>@endif
                            <tr><td colspan="3">Total</td><td class="angka" style="font-size:16px">{{ rupiah($p->total) }}</td>@unless ($p->is_penawaran)<td></td>@endunless</tr>
                            @if ($pemilik && ! $p->is_penawaran)
                                @php($hpp = $p->items->sum(fn ($i) => $i->hpp * $i->qty))
                                <tr><td colspan="3" class="redup" style="font-weight:400">Laba kotor (khusus pemilik)</td><td class="angka redup" style="font-weight:400">{{ rupiah($p->subtotal - $p->diskon - $hpp) }}</td><td></td></tr>
                            @endif
                        </tfoot>
                    </table>
                </div>
            </div>

            @unless ($p->is_penawaran)
                <div class="kartu">
                    <div class="kepala">
                        <h2>Surat jalan & pengambilan</h2>
                        @if ($sisaKeluar > 0 && ! $p->is_batal)
                            <div class="aksi">
                                <a href="{{ route('pengiriman.create', $p) }}?jenis=kirim" class="btn utama kecil">+ Buat surat jalan</a>
                                <a href="{{ route('pengiriman.create', $p) }}?jenis=ambil" class="btn kecil">+ Catat diambil di toko</a>
                            </div>
                        @endif
                    </div>
                    <div class="badan rapat">
                        <ul class="daftar-ringkas">
                            @forelse ($p->pengiriman as $k)
                                <li>
                                    <div>
                                        <b class="mono">{{ $k->nomor }}</b> · {{ tanggal_id($k->tanggal, false, true) }}
                                        <small class="redup" style="display:block">
                                            {{ $k->items->map(fn ($i) => qty($i->qty).' '.$i->penjualanItem->satuan.' '.\Illuminate\Support\Str::limit(optional($p->items->firstWhere('id', $i->penjualan_item_id))->barang?->nama, 28))->implode(' · ') }}
                                        </small>
                                        @if ($k->jenis === 'kirim')<small class="redup" style="display:block">{{ $k->kendaraan?->label }} · sopir {{ $k->sopir }}@if ($k->penerima) · diterima {{ $k->penerima }}@endif</small>@endif
                                    </div>
                                    <div class="kanan">
                                        {!! badge($k->status_label, $k->jenis === 'ambil' ? 'hijau' : (['dijadwalkan' => 'oranye', 'dikirim' => 'biru', 'diterima' => 'hijau'][$k->status] ?? '')) !!}
                                        @if ($k->jenis === 'kirim')<br><a href="{{ route('pengiriman.cetak', $k) }}" target="_blank"><small>cetak surat jalan</small></a>@endif
                                    </div>
                                </li>
                            @empty
                                <li class="kosong">Belum ada barang keluar.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            @endunless
        </div>

        <div>
            @if ($p->is_penawaran && ! $p->is_batal)
                <div class="kartu">
                    <div class="kepala"><h2>Penawaran</h2></div>
                    <div class="badan">
                        <p>Total penawaran <b>{{ rupiah($p->total) }}</b>, berlaku sampai {{ tanggal_id($p->berlaku_sampai) }}.</p>
                        <form method="post" action="{{ route('penjualan.setujui', $p) }}" data-konfirmasi="Jadikan penawaran ini penjualan? Barang akan dicatat sebagai pesanan pelanggan.">
                            @csrf
                            <button class="btn utama penuh">✓ Setujui jadi penjualan</button>
                        </form>
                        <small class="redup">Harga mengikuti penawaran. Pembayaran tempo sesuai ketentuan pelanggan.</small>
                    </div>
                </div>
            @endif

            @unless ($p->is_penawaran)
                <div class="kartu">
                    <div class="kepala"><h2>Pembayaran</h2></div>
                    <div class="badan">
                        <div style="display:flex;justify-content:space-between"><span>Total</span><b>{{ rupiah($p->total) }}</b></div>
                        <div style="display:flex;justify-content:space-between"><span>Sudah dibayar</span><b style="color:var(--hijau)">{{ rupiah($p->dibayar) }}</b></div>
                        @if ($giroMenunggu > 0)<div style="display:flex;justify-content:space-between"><span>Giro belum cair</span><b style="color:var(--biru)">{{ rupiah($giroMenunggu) }}</b></div>@endif
                        <div style="display:flex;justify-content:space-between;border-top:1px solid var(--garis);margin-top:6px;padding-top:6px"><span>Sisa tagihan</span><b style="font-size:18px;color:{{ $p->sisa > 0 ? 'var(--merah)' : 'var(--hijau)' }}">{{ rupiah($p->sisa) }}</b></div>
                        @if ($p->total > 0)<div class="progress hijau" style="margin-top:8px"><div style="width:{{ min(100, $p->dibayar / $p->total * 100) }}%"></div></div>@endif
                    </div>
                    <div class="badan rapat" style="border-top:1px solid var(--garis)">
                        <ul class="daftar-ringkas">
                            @foreach ($p->pembayaran as $b)
                                <li><div>{{ tanggal_id($b->tanggal) }}<small class="redup" style="display:block">{{ \App\Models\Pembayaran::METODE[$b->metode] ?? $b->metode }} · {{ $b->keterangan }}</small></div><div class="kanan tebal">{{ rupiah($b->jumlah) }}</div></li>
                            @endforeach
                            @foreach ($p->giro->where('status', '!=', 'cair') as $g)
                                <li><div>Giro {{ $g->bank }} {{ $g->nomor }}<small class="redup" style="display:block">jatuh tempo {{ tanggal_id($g->jatuh_tempo) }}</small></div>
                                    <div class="kanan">{{ rupiah($g->nominal) }}<br>{!! badge(\App\Models\Giro::STATUS[$g->status], $g->status === 'ditolak' ? 'merah' : 'biru') !!}</div></li>
                            @endforeach
                        </ul>
                    </div>
                    @if ($p->sisa - $giroMenunggu > 0 && ! $p->is_batal)
                        <div class="badan" style="border-top:1px solid var(--garis)">
                            <form method="post" action="{{ route('penjualan.bayar', $p) }}" id="form-bayar">
                                @csrf
                                <div class="isian">
                                    <label>Terima pembayaran</label>
                                    <input type="text" name="jumlah" data-rupiah inputmode="numeric" value="{{ number_format($p->sisa - $giroMenunggu, 0, ',', '.') }}">
                                </div>
                                <div class="pilihan" style="margin-bottom:10px">
                                    @foreach (\App\Models\Pembayaran::METODE as $k => $l)
                                        <label><input type="radio" name="metode" value="{{ $k }}" @checked($k === 'transfer')><span>{{ $l }}</span></label>
                                    @endforeach
                                </div>
                                <div id="isian-giro" class="baris-form" hidden>
                                    <div><label>No. giro</label><input type="text" name="giro_nomor" placeholder="CG 123456"></div>
                                    <div><label>Bank</label><input type="text" name="giro_bank" placeholder="BCA"></div>
                                    <div><label>Jatuh tempo giro</label><input type="date" name="giro_jatuh_tempo"></div>
                                </div>
                                <div class="isian"><input type="text" name="keterangan" placeholder="Keterangan (opsional), mis. transfer BCA"></div>
                                <button class="btn hijau penuh">Simpan pembayaran</button>
                            </form>
                        </div>
                    @endif
                </div>
            @endunless

            @if ($pemilik && ! $p->is_batal)
                <div class="kartu">
                    <div class="kepala"><h2>Batalkan</h2></div>
                    <div class="badan">
                        <form method="post" action="{{ route('penjualan.batal', $p) }}" data-konfirmasi="Batalkan transaksi ini? Barang yang sudah keluar akan dikembalikan ke stok.">
                            @csrf
                            <div class="isian"><input type="text" name="alasan" placeholder="Alasan pembatalan" required></div>
                            <button class="btn bahaya penuh">Batalkan transaksi</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('skrip')
<script>
    document.querySelectorAll('#form-bayar input[name=metode]').forEach(function (r) {
        r.addEventListener('change', function () {
            document.getElementById('isian-giro').hidden = document.querySelector('#form-bayar input[name=metode]:checked').value !== 'giro';
        });
    });
</script>
@endpush
