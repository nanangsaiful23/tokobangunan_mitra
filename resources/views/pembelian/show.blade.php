@extends('layouts.app')

@section('isi')
    <div class="grid grid-21">
        <div class="kartu">
            <div class="kepala"><h2>{{ $p->supplier->nama }}</h2>{!! badge_bayar($p) !!}</div>
            <div class="badan">
                <dl class="info-list">
                    <dt>Nomor</dt><dd class="mono">{{ $p->nomor }}</dd>
                    <dt>Faktur supplier</dt><dd class="mono">{{ $p->no_faktur ?? '-' }}</dd>
                    <dt>Tanggal terima</dt><dd>{{ tanggal_id($p->tanggal, true) }} · dicatat {{ $p->user?->name }}</dd>
                    @if ($p->jatuh_tempo)<dt>Jatuh tempo</dt><dd>{{ tanggal_id($p->jatuh_tempo) }} ({{ hari_lalu($p->jatuh_tempo) }})</dd>@endif
                </dl>
            </div>
            <div class="badan rapat tabel-bungkus">
                <table class="tabel">
                    <thead><tr><th>Barang</th><th class="angka">Jumlah</th><th class="angka">Harga beli</th><th class="angka">Subtotal</th><th class="angka">Masuk stok</th></tr></thead>
                    <tbody>
                    @foreach ($p->items as $it)
                        <tr>
                            <td><a href="{{ route('barang.show', $it->barang_id) }}">{{ $it->barang->nama }}</a><span class="sub">{{ $it->barang->kode }}</span></td>
                            <td class="angka">{{ qty($it->qty) }} {{ $it->satuan }}</td>
                            <td class="angka">{{ rupiah($it->harga) }}</td>
                            <td class="angka">{{ rupiah($it->subtotal) }}</td>
                            <td class="angka">+{{ qty($it->qty * $it->isi) }} {{ $it->barang->satuan_dasar }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                        <tr><td colspan="3">Subtotal</td><td class="angka">{{ rupiah($p->subtotal) }}</td><td></td></tr>
                        @if ($p->diskon > 0)<tr><td colspan="3">Diskon faktur</td><td class="angka">−{{ rupiah($p->diskon) }}</td><td></td></tr>@endif
                        @if ($p->ongkos_angkut > 0)<tr><td colspan="3">Ongkos angkut <small class="redup">(dibebankan ke HPP)</small></td><td class="angka">{{ rupiah($p->ongkos_angkut) }}</td><td></td></tr>@endif
                        <tr><td colspan="3">Total</td><td class="angka">{{ rupiah($p->total) }}</td><td></td></tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="kartu">
            <div class="kepala"><h2>Pembayaran hutang</h2></div>
            <div class="badan">
                <div style="display:flex;justify-content:space-between"><span>Total faktur</span><b>{{ rupiah($p->total) }}</b></div>
                <div style="display:flex;justify-content:space-between"><span>Sudah dibayar</span><b style="color:var(--hijau)">{{ rupiah($p->dibayar) }}</b></div>
                <div style="display:flex;justify-content:space-between;border-top:1px solid var(--garis);margin-top:6px;padding-top:6px"><span>Sisa</span><b style="font-size:18px">{{ rupiah($p->sisa) }}</b></div>
            </div>
            <div class="badan rapat" style="border-top:1px solid var(--garis)">
                <ul class="daftar-ringkas">
                    @foreach ($p->pembayaran as $b)
                        <li><div>{{ tanggal_id($b->tanggal) }}<small class="redup" style="display:block">{{ ucfirst($b->metode) }} · {{ $b->keterangan }}</small></div><div class="kanan tebal">{{ rupiah($b->jumlah) }}</div></li>
                    @endforeach
                </ul>
            </div>
            @if ($p->sisa > 0)
                <div class="badan" style="border-top:1px solid var(--garis)">
                    <form method="post" action="{{ route('pembelian.bayar', $p) }}">
                        @csrf
                        <div class="isian"><label>Bayar</label><input type="text" name="jumlah" data-rupiah value="{{ number_format($p->sisa, 0, ',', '.') }}"></div>
                        <div class="pilihan" style="margin-bottom:10px">
                            @foreach (['transfer' => 'Transfer', 'tunai' => 'Tunai', 'giro' => 'Giro'] as $k => $l)<label><input type="radio" name="metode" value="{{ $k }}" @checked($k === 'transfer')><span>{{ $l }}</span></label>@endforeach
                        </div>
                        <div class="isian"><input type="text" name="keterangan" placeholder="Keterangan, mis. transfer BCA"></div>
                        <button class="btn hijau penuh">Simpan pembayaran</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection
