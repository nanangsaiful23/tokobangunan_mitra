@extends('layouts.app')

@section('aksi-atas')
    <a href="{{ route('kasir') }}" class="btn utama">+ Transaksi baru</a>
@endsection

@section('isi')
    @php($pemilik = auth()->user()->isPemilik())
    <p class="redup" style="margin:-4px 0 14px">{{ tanggal_id(now(), true) }} · selamat bekerja, {{ auth()->user()->name }}.</p>

    <div class="grid grid-4">
        <div class="kartu stat">
            <div class="label">Penjualan hari ini</div>
            <div class="nilai">{{ rupiah($omzetHariIni) }}</div>
            <div class="catatan">{{ $notaHariIni }} nota · rata-rata 7 hari {{ rupiah($rataHarian) }}</div>
        </div>
        <div class="kartu stat">
            <div class="label">Uang masuk hari ini</div>
            <div class="nilai">{{ rupiah($uangMasuk->sum()) }}</div>
            <div class="catatan">
                @forelse ($uangMasuk as $m => $s){{ \App\Models\Pembayaran::METODE[$m] ?? $m }} {{ rupiah($s, false) }}@if (! $loop->last) · @endif
                @empty belum ada @endforelse
            </div>
        </div>
        <a class="kartu stat {{ $terlambat->n ? 'peringatan' : '' }}" href="{{ route('piutang.index') }}">
            <div class="label">Piutang belum tertagih</div>
            <div class="nilai">{{ rupiah($piutang->s) }}</div>
            <div class="catatan">{{ $piutang->n }} nota · <b style="color:var(--merah)">{{ $terlambat->n }} lewat jatuh tempo ({{ rupiah($terlambat->s) }})</b></div>
        </a>
        @if ($pemilik)
            <a class="kartu stat" href="{{ route('laporan.index') }}">
                <div class="label">Laba kotor bulan ini</div>
                <div class="nilai">{{ rupiah($labaBulan) }}</div>
                <div class="catatan">dari penjualan {{ rupiah($omzetBulan) }} ({{ $omzetBulan > 0 ? number_format($labaBulan / $omzetBulan * 100, 1, ',', '.') : 0 }}%)</div>
            </a>
        @else
            <a class="kartu stat" href="{{ route('stok.index') }}">
                <div class="label">Stok menipis</div>
                <div class="nilai">{{ $menipis->count() }} barang</div>
                <div class="catatan">perlu dipesan ulang</div>
            </a>
        @endif
    </div>

    <div class="grid grid-21">
        <div class="kartu">
            <div class="kepala"><h2>Penjualan 30 hari terakhir</h2><small class="redup aksi">abu-abu = hari Minggu</small></div>
            <div class="badan">
                @php($maks = max(1, $grafik->max('omzet')))
                <div class="grafik">
                    @foreach ($grafik as $g)
                        <div class="bt {{ $g['tgl']->isSunday() ? 'minggu' : '' }} {{ $g['tgl']->isToday() ? 'hari-ini' : '' }}">
                            <span class="tip">{{ tanggal_id($g['tgl'], true) }}<br>{{ rupiah($g['omzet']) }}</span>
                            <div class="isi-bt" style="height: {{ round($g['omzet'] / $maks * 100, 1) }}%"></div>
                        </div>
                    @endforeach
                </div>
                <div class="grafik-label"><span>{{ tanggal_id($grafik->first()['tgl']) }}</span><span>Hari ini</span></div>
            </div>
        </div>
        <div class="kartu">
            <div class="kepala"><h2>Terlaris 30 hari</h2><a class="aksi" href="{{ $pemilik ? route('laporan.barang') : route('barang.index') }}">Semua →</a></div>
            <div class="badan">
                @php($top = max(1, $terlaris->max('omzet')))
                <div class="bar-h">
                    @foreach ($terlaris as $t)
                        <div class="baris">
                            <a href="{{ route('barang.show', $t->id) }}">{{ $t->nama }}</a>
                            <span class="angka">{{ rupiah($t->omzet) }}</span>
                            <div class="progress"><div style="width: {{ $t->omzet / $top * 100 }}%"></div></div>
                            <small class="redup">{{ qty($t->qty) }} {{ $t->satuan_dasar }} terjual</small>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="kartu">
            <div class="kepala"><h2>⛟ Pengiriman hari ini</h2><a class="aksi" href="{{ route('pengiriman.index') }}">Buka jadwal →</a></div>
            <div class="badan rapat">
                @if ($pengirimanHariIni->isEmpty())
                    <div class="kosong">Belum ada pengiriman hari ini.</div>
                @else
                    <ul class="daftar-ringkas">
                        @foreach ($pengirimanHariIni as $k)
                            <li>
                                <div>
                                    <a href="{{ route('penjualan.show', $k->penjualan_id) }}" class="tebal">{{ $k->penjualan->nama_pelanggan }}</a>
                                    <small class="redup" style="display:block">{{ $k->nomor }} · {{ $k->tanggal->format('H:i') }} · {{ $k->kendaraan?->nama }} ({{ $k->sopir }})</small>
                                    <small class="redup" style="display:block">{{ \Illuminate\Support\Str::limit($k->alamat, 60) }}</small>
                                </div>
                                <div class="kanan">{!! badge($k->status_label, ['dijadwalkan' => 'oranye', 'dikirim' => 'biru', 'diterima' => 'hijau'][$k->status] ?? '') !!}</div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
        <div class="kartu">
            <div class="kepala"><h2>Pesanan belum keluar gudang</h2><small class="aksi redup">dikirim bertahap / titip</small></div>
            <div class="badan rapat">
                @if ($belumKeluar->isEmpty())
                    <div class="kosong">Semua pesanan sudah dikirim.</div>
                @else
                    <ul class="daftar-ringkas">
                        @foreach ($belumKeluar as $p)
                            <li>
                                <div>
                                    <a href="{{ route('penjualan.show', $p) }}" class="tebal">{{ $p->nama_pelanggan }}</a>
                                    <small class="redup" style="display:block">{{ $p->nomor }} · {{ tanggal_id($p->tanggal) }} · {{ \App\Models\Penjualan::CARA_AMBIL[$p->cara_ambil] }}</small>
                                </div>
                                <div class="kanan">
                                    @php($pct = $p->qty_total > 0 ? $p->qty_keluar_total / $p->qty_total * 100 : 0)
                                    <small>{{ round($pct) }}% keluar</small>
                                    <div class="progress" style="width:90px;margin-top:4px"><div style="width:{{ $pct }}%"></div></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-3">
        <div class="kartu">
            <div class="kepala"><h2>Piutang jatuh tempo</h2><a class="aksi" href="{{ route('piutang.index') }}">Semua →</a></div>
            <div class="badan rapat">
                <ul class="daftar-ringkas">
                    @forelse ($jatuhTempo as $p)
                        <li>
                            <div>
                                <a href="{{ route('penjualan.show', $p) }}" class="tebal">{{ $p->nama_pelanggan }}</a>
                                <small class="redup" style="display:block">{{ $p->nomor }} · jatuh tempo {{ hari_lalu($p->jatuh_tempo) }}</small>
                            </div>
                            <div class="kanan"><b>{{ rupiah($p->sisa) }}</b><br>{!! badge_bayar($p) !!}</div>
                        </li>
                    @empty
                        <li class="kosong">Tidak ada.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="kartu">
            <div class="kepala"><h2>Giro akan cair</h2><a class="aksi" href="{{ route('giro.index') }}">Semua →</a></div>
            <div class="badan rapat">
                <ul class="daftar-ringkas">
                    @forelse ($giro as $g)
                        <li>
                            <div>
                                <b>{{ $g->pelanggan?->nama }}</b>
                                <small class="redup" style="display:block">{{ $g->bank }} {{ $g->nomor }} · {{ tanggal_id($g->jatuh_tempo) }} ({{ hari_lalu($g->jatuh_tempo) }})</small>
                            </div>
                            <div class="kanan"><b>{{ rupiah($g->nominal) }}</b></div>
                        </li>
                    @empty
                        <li class="kosong">Tidak ada giro yang menunggu.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="kartu">
            <div class="kepala"><h2>Stok menipis</h2><a class="aksi" href="{{ route('pembelian.create') }}">Buat pembelian →</a></div>
            <div class="badan rapat">
                <ul class="daftar-ringkas">
                    @forelse ($menipis->take(8) as $b)
                        <li>
                            <div>
                                <a href="{{ route('barang.show', $b) }}" class="tebal">{{ $b->nama }}</a>
                                <small class="redup" style="display:block">minimum {{ qty($b->stok_minimum) }} {{ $b->satuan_dasar }}</small>
                            </div>
                            <div class="kanan"><span class="stk habis">{{ qty($b->stok) }} {{ $b->satuan_dasar }}</span></div>
                        </li>
                    @empty
                        <li class="kosong">Stok aman.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <div class="kartu" id="cek-tutup">
        <div class="kepala">
            <h2>Cek stok tutup toko</h2>
            <div class="aksi" style="display:flex;gap:6px;align-items:center">
                <small class="redup">{{ $cekTutupOtomatis ? 'otomatis: 10 barang paling sering terjual 30 hari' : 'barang bertanda fast moving' }}</small>
                <a class="btn kecil" href="https://wa.me/?text={{ rawurlencode($teksCekTutup) }}" target="_blank" rel="noopener">Buka WhatsApp</a>
                <button type="button" class="btn kecil utama" id="btn-salin-cek" @disabled($cekTutup->isEmpty())>Salin teks WA</button>
            </div>
        </div>
        <div class="badan rapat">
            @if ($cekTutup->isEmpty())
                <p class="kosong" style="padding:12px 16px">Belum ada barang. Centang "Fast moving" di halaman ubah barang.</p>
            @else
                <ul class="daftar-ringkas" style="columns:2 280px;column-gap:24px">
                    @foreach ($cekTutup as $b)
                        <li style="break-inside:avoid">
                            <a href="{{ route('barang.show', $b) }}" class="tebal">{{ $b->nama }}</a>
                            <div class="kanan"><span class="stk {{ $b->menipis ? 'habis' : '' }}">{{ $b->uraiStok() }}</span></div>
                        </li>
                    @endforeach
                </ul>
            @endif
            <textarea id="teks-cek-tutup" hidden readonly>{{ $teksCekTutup }}</textarea>
            <p class="bantu" style="padding:0 16px 12px">Tempel ke grup WA, isi kolom "Real" dari hitungan fisik. Bila ada selisih, koreksi lewat stok opname di halaman barang. Atur daftarnya dengan mencentang "Fast moving" di halaman ubah barang.</p>
        </div>
    </div>

    <div class="kartu">
        <div class="kepala"><h2>Transaksi terbaru</h2><a class="aksi" href="{{ route('penjualan.index') }}">Semua penjualan →</a></div>
        <div class="badan rapat tabel-bungkus">
            <table class="tabel">
                <thead><tr><th>Nomor</th><th>Waktu</th><th>Pelanggan</th><th>Pengambilan</th><th class="angka">Total</th><th>Bayar</th></tr></thead>
                <tbody>
                @foreach ($terbaru as $p)
                    <tr data-href="{{ route('penjualan.show', $p) }}">
                        <td class="mono">{{ $p->nomor }}</td>
                        <td class="nowrap">{{ tanggal_id($p->tanggal, false, true) }}</td>
                        <td>{{ $p->nama_pelanggan }}<span class="sub">{{ $p->pelanggan?->kategori_label ?? 'Eceran' }}</span></td>
                        <td>{{ \App\Models\Penjualan::CARA_AMBIL[$p->cara_ambil] }}</td>
                        <td class="angka">{{ rupiah($p->total) }}</td>
                        <td>{!! badge_bayar($p) !!}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('skrip')
<script>
    document.getElementById('btn-salin-cek')?.addEventListener('click', async function () {
        const btn = this;
        const teks = document.getElementById('teks-cek-tutup').value;
        try {
            await navigator.clipboard.writeText(teks);
        } catch (e) {
            // cadangan bila halaman dibuka lewat http biasa (bukan https/localhost)
            const area = document.createElement('textarea');
            area.value = teks;
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            document.execCommand('copy');
            area.remove();
        }
        const awal = btn.textContent;
        btn.textContent = 'Tersalin ✓';
        setTimeout(() => btn.textContent = awal, 2000);
    });
</script>
@endpush
