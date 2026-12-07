@extends('layouts.app')

@section('isi')
    <div class="tab">
        <a href="?tab=jadwal" class="{{ $tab === 'jadwal' ? 'aktif' : '' }}">Jadwal hari ini & berjalan</a>
        <a href="?tab=menunggu" class="{{ $tab === 'menunggu' ? 'aktif' : '' }}">Pesanan belum keluar ({{ $menunggu->count() }})</a>
        <a href="?tab=riwayat" class="{{ $tab === 'riwayat' ? 'aktif' : '' }}">Riwayat surat jalan</a>
    </div>

    @if ($tab === 'jadwal')
        <div class="grid grid-3" style="margin-bottom:16px">
            @foreach ($kendaraan as $kd)
                @php($tugas = $data->where('kendaraan_id', $kd->id))
                <div class="kartu stat">
                    <div class="label">⛟ {{ $kd->nama }} · {{ $kd->nopol }}</div>
                    <div class="nilai" style="font-size:18px">{{ $tugas->count() }} rit</div>
                    <div class="catatan">Sopir {{ $kd->sopir }} · {{ $kd->kapasitas }} ·
                        {{ $tugas->where('status', 'dikirim')->count() ? 'sedang di jalan' : ($tugas->where('status', 'dijadwalkan')->count() ? 'menunggu berangkat' : 'di toko') }}</div>
                </div>
            @endforeach
        </div>
        <div class="kartu">
            <div class="badan rapat tabel-bungkus">
                <table class="tabel">
                    <thead><tr><th>Surat jalan</th><th>Jam</th><th>Tujuan</th><th>Muatan</th><th>Armada</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($data as $k)
                        <tr>
                            <td class="mono"><a href="{{ route('penjualan.show', $k->penjualan_id) }}">{{ $k->nomor }}</a><span class="sub">{{ $k->penjualan->nomor }}</span></td>
                            <td class="nowrap">{{ $k->tanggal->isToday() ? $k->tanggal->format('H:i') : tanggal_id($k->tanggal, false, true) }}</td>
                            <td><b>{{ $k->penjualan->nama_pelanggan }}</b>@if ($k->penjualan->proyek)<span class="sub">{{ $k->penjualan->proyek->nama }}</span>@endif<span class="sub">{{ $k->alamat }}</span></td>
                            <td style="font-size:13px">{!! $k->items->map(fn ($i) => '<b>'.qty($i->qty).' '.e($i->penjualanItem->satuan).'</b> '.e($i->penjualanItem->barang->nama))->implode('<br>') !!}</td>
                            <td>{{ $k->kendaraan?->nama }}<span class="sub">{{ $k->sopir }}</span></td>
                            <td>{!! badge($k->status_label, ['dijadwalkan' => 'oranye', 'dikirim' => 'biru', 'diterima' => 'hijau'][$k->status] ?? '') !!}
                                @if ($k->penerima)<span class="sub">diterima {{ $k->penerima }} {{ $k->diterima_at?->format('H:i') }}</span>@endif</td>
                            <td class="nowrap">
                                <a class="btn kecil" target="_blank" href="{{ route('pengiriman.cetak', $k) }}">Cetak</a>
                                @if ($k->status === 'dijadwalkan')
                                    <form method="post" action="{{ route('pengiriman.status', $k) }}" style="display:inline">@csrf<input type="hidden" name="status" value="dikirim"><button class="btn kecil">Berangkat</button></form>
                                @elseif ($k->status === 'dikirim')
                                    <form method="post" action="{{ route('pengiriman.status', $k) }}" style="display:inline-flex;gap:4px">@csrf<input type="hidden" name="status" value="diterima">
                                        <input type="text" name="penerima" placeholder="Nama penerima" style="width:130px;padding:4px 8px"><button class="btn kecil hijau">Diterima</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="kosong">Tidak ada jadwal pengiriman. Surat jalan dibuat dari halaman detail penjualan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($tab === 'menunggu')
        <div class="kartu">
            <div class="kepala"><h2>Barang sudah dibeli tapi belum keluar gudang</h2><small class="aksi redup">pesanan kirim bertahap & barang titipan pelanggan</small></div>
            <div class="badan rapat tabel-bungkus">
                <table class="tabel">
                    <thead><tr><th>Nota</th><th>Pelanggan / tujuan</th><th>Sisa barang</th><th>Progres</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($menunggu as $p)
                        @php($pct = $p->qty_total > 0 ? $p->qty_keluar_total / $p->qty_total * 100 : 0)
                        <tr>
                            <td class="mono"><a href="{{ route('penjualan.show', $p) }}">{{ $p->nomor }}</a><span class="sub">{{ tanggal_id($p->tanggal) }} · {{ hari_lalu($p->tanggal) }}</span></td>
                            <td><b>{{ $p->nama_pelanggan }}</b><span class="sub">{{ \App\Models\Penjualan::CARA_AMBIL[$p->cara_ambil] }}{{ $p->proyek ? ' · '.$p->proyek->nama : '' }}</span>@if ($p->alamat_kirim)<span class="sub">{{ $p->alamat_kirim }}</span>@endif</td>
                            <td style="font-size:13px">{!! $p->items->filter(fn ($i) => $i->sisa_keluar > 0)->map(fn ($i) => '<b>'.qty($i->sisa_keluar).' '.e($i->satuan).'</b> '.e($i->barang->nama))->implode('<br>') !!}</td>
                            <td style="min-width:110px"><small>{{ round($pct) }}% keluar</small><div class="progress"><div style="width:{{ $pct }}%"></div></div></td>
                            <td class="nowrap">
                                @if ($p->cara_ambil === 'kirim')
                                    <a class="btn kecil utama" href="{{ route('pengiriman.create', $p) }}?jenis=kirim">Buat surat jalan</a>
                                @else
                                    <a class="btn kecil" href="{{ route('pengiriman.create', $p) }}?jenis=ambil">Catat diambil</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="kosong">Semua pesanan sudah keluar gudang.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="kartu">
            <div class="kepala">
                <form class="filter" method="get">
                    <input type="hidden" name="tab" value="riwayat">
                    <select name="jenis"><option value="">Kirim & ambil</option><option value="kirim" @selected(request('jenis') === 'kirim')>Dikirim</option><option value="ambil" @selected(request('jenis') === 'ambil')>Diambil di toko</option></select>
                    <select name="kendaraan"><option value="">Semua armada</option>@foreach ($kendaraan as $kd)<option value="{{ $kd->id }}" @selected(request('kendaraan') == $kd->id)>{{ $kd->nama }}</option>@endforeach</select>
                    <button class="btn">Tampilkan</button>
                </form>
            </div>
            <div class="badan rapat tabel-bungkus">
                <table class="tabel">
                    <thead><tr><th>Nomor</th><th>Tanggal</th><th>Pelanggan</th><th>Jenis</th><th>Armada</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($data as $k)
                        <tr>
                            <td class="mono"><a href="{{ route('penjualan.show', $k->penjualan_id) }}">{{ $k->nomor }}</a><span class="sub">{{ $k->penjualan->nomor }}</span></td>
                            <td class="nowrap">{{ tanggal_id($k->tanggal, false, true) }}</td>
                            <td>{{ $k->penjualan->nama_pelanggan }}</td>
                            <td>{{ $k->jenis === 'kirim' ? 'Dikirim' : 'Diambil' }}<span class="sub">{{ $k->items->count() }} jenis barang</span></td>
                            <td>{{ $k->kendaraan?->nama ?? '-' }}<span class="sub">{{ $k->sopir }}</span></td>
                            <td>{!! badge($k->status_label, $k->status === 'diterima' ? 'hijau' : 'oranye') !!}</td>
                            <td>@if ($k->jenis === 'kirim')<a target="_blank" href="{{ route('pengiriman.cetak', $k) }}">cetak</a>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.halaman', ['p' => $data])
        </div>
    @endif
@endsection
