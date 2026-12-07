<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $judul ?? 'Beranda' }} · {{ $toko->nama_toko }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('kepala')
</head>
<body>
@php($u = auth()->user())
@php($menu = function (string $route, string $ikon, string $label, ?int $hitung = null, array $pola = []) {
    $aktif = request()->routeIs($route) || collect($pola)->contains(fn ($p) => request()->routeIs($p));
    return '<a href="'.route($route).'" class="'.($aktif ? 'aktif' : '').'"><span class="i">'.$ikon.'</span>'.e($label)
        .($hitung ? '<span class="hitung">'.$hitung.'</span>' : '').'</a>';
})
<div class="kerangka">
    <aside class="sidebar">
        <div class="logo">
            <div class="nama"><span class="ikon">⌂</span>{{ $toko->nama_toko }}</div>
            <small>{{ $toko->kota }}</small>
        </div>
        <nav class="nav">
            {!! $menu('beranda', '◉', 'Beranda') !!}
            {!! $menu('kasir', '⊞', 'Kasir') !!}

            <div class="grup">Penjualan</div>
            {!! $menu('penjualan.index', '☰', 'Daftar Penjualan', null, ['penjualan.show']) !!}
            {!! $menu('penawaran.index', '✎', 'Penawaran Harga', $lencana['penawaran'] ?? null) !!}
            {!! $menu('pengiriman.index', '⛟', 'Pengiriman', $lencana['pengiriman'] ?? null, ['pengiriman.*']) !!}
            {!! $menu('piutang.index', '◷', 'Piutang & Giro', $lencana['piutang'] ?? null, ['giro.*']) !!}
            {!! $menu('pelanggan.index', '☺', 'Pelanggan & Proyek', null, ['pelanggan.*']) !!}

            <div class="grup">Gudang</div>
            {!! $menu('barang.index', '▦', 'Barang & Harga', null, ['barang.*', 'harga.*']) !!}
            {!! $menu('stok.index', '⇅', 'Stok & Kartu Stok', $lencana['stok'] ?? null) !!}
            {!! $menu('pembelian.index', '⬇', 'Pembelian & Hutang', null, ['pembelian.*']) !!}
            {!! $menu('supplier.index', '⚑', 'Supplier') !!}

            @if ($u->isPemilik())
                <div class="grup">Pemilik</div>
                {!! $menu('laporan.index', '▤', 'Laporan', null, ['laporan.*']) !!}
                {!! $menu('pengaturan', '⚙', 'Pengaturan') !!}
            @endif
        </nav>
        <div class="kaki">Versi demo · data contoh</div>
    </aside>

    <div class="utama">
        <header class="topbar">
            <button class="burger" type="button" aria-label="Menu">☰</button>
            <div class="judul">{{ $judul ?? 'Beranda' }}</div>
            <div class="kanan">
                @yield('aksi-atas')
                <div class="pengguna">
                    <b>{{ $u->name }}</b>
                    <small>{{ $u->peran_label }}</small>
                </div>
                <form method="post" action="{{ route('keluar') }}">
                    @csrf
                    <button class="btn kecil" type="submit">Keluar</button>
                </form>
            </div>
        </header>
        <main class="isi">
            @include('partials.flash')
            @yield('isi')
        </main>
    </div>
</div>
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
@stack('skrip')
</body>
</html>
