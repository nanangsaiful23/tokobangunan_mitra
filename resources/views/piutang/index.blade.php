@extends('layouts.app')

@section('isi')
    <div class="tab">
        <a href="{{ route('piutang.index') }}" class="aktif">Piutang pelanggan</a>
        <a href="{{ route('giro.index') }}">Giro mundur</a>
    </div>

    <div class="grid grid-4">
        @foreach ($umur as $k => $u)
            <a class="kartu stat {{ $k !== 'belum' && $u['nilai'] > 0 ? 'peringatan' : '' }}" href="?umur={{ urlencode($k) }}" style="{{ request('umur') === $k ? 'border-color:var(--aksen)' : '' }}">
                <div class="label">{{ $u['label'] }}</div>
                <div class="nilai">{{ rupiah($u['nilai']) }}</div>
                <div class="catatan">{{ $u['n'] }} nota · {{ $total > 0 ? round($u['nilai'] / $total * 100) : 0 }}% dari total</div>
            </a>
        @endforeach
    </div>

    <div class="grid grid-12">
        <div class="kartu">
            <div class="kepala"><h2>Per pelanggan</h2><small class="aksi redup">total {{ rupiah($total) }}</small></div>
            <div class="badan rapat">
                <ul class="daftar-ringkas">
                    @foreach ($perPelanggan as $r)
                        <li>
                            <div style="min-width:0">
                                <a class="tebal" href="{{ route('pelanggan.show', $r->pelanggan) }}">{{ $r->pelanggan->nama }}</a>
                                <small class="redup" style="display:block">{{ $r->nota }} nota · {{ $r->pelanggan->kategori_label }}@if ($r->giro > 0) · giro {{ rupiah($r->giro) }}@endif</small>
                                @if ($r->pelanggan->limit_kredit > 0)
                                    @php($pakai = min(100, $r->sisa / $r->pelanggan->limit_kredit * 100))
                                    <div class="progress" style="margin-top:4px;width:160px" title="Pemakaian limit kredit"><div style="width:{{ $pakai }}%;{{ $pakai > 90 ? 'background:var(--merah)' : '' }}"></div></div>
                                @endif
                            </div>
                            <div class="kanan">
                                <b>{{ rupiah($r->sisa) }}</b>
                                @if ($r->telat > 0)<small style="display:block;color:var(--merah)">telat {{ rupiah($r->telat) }}</small>@endif
                                @if ($r->pelanggan->telepon && $r->telat > 0)
                                    <a target="_blank" href="{{ wa_link($r->pelanggan->telepon, "Yth. {$r->pelanggan->nama}, kami dari {$toko->nama_toko} mengingatkan tagihan yang telah jatuh tempo sebesar ".rupiah($r->telat).". Pembayaran dapat ditransfer ke {$toko->rekening}. Terima kasih.") }}"><small>tagih via WA</small></a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="kartu">
            <div class="kepala"><h2>Nota belum lunas</h2>
                @if (request('umur'))<span class="badge oranye">{{ \App\Http\Controllers\PiutangController::UMUR[request('umur')] ?? '' }}</span><a href="{{ route('piutang.index') }}" class="aksi">tampilkan semua</a>@endif
            </div>
            <div class="badan rapat tabel-bungkus">
                <table class="tabel">
                    <thead><tr><th>Nota</th><th>Pelanggan</th><th>Jatuh tempo</th><th class="angka">Total</th><th class="angka">Sisa</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($nota as $p)
                        <tr data-href="{{ route('penjualan.show', $p) }}">
                            <td class="mono">{{ $p->nomor }}<span class="sub">{{ tanggal_id($p->tanggal) }}</span></td>
                            <td>{{ $p->nama_pelanggan }}<span class="sub">{{ $p->proyek?->nama }}</span></td>
                            <td class="nowrap">{{ tanggal_id($p->jatuh_tempo) }}<span class="sub" style="{{ $p->terlambat ? 'color:var(--merah)' : '' }}">{{ hari_lalu($p->jatuh_tempo) }}</span></td>
                            <td class="angka">{{ rupiah($p->total) }}</td>
                            <td class="angka tebal">{{ rupiah($p->sisa) }}</td>
                            <td>{!! badge_bayar($p) !!}@if ($p->giro->where('status', 'menunggu')->count())<span class="sub">ada giro</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="kosong">Tidak ada piutang.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
