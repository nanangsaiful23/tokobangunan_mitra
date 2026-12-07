<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · {{ $toko->nama_toko }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<div class="halaman-masuk">
    <div class="kiri">
        <div>
            <div class="logo" style="padding:0;border:0"><div class="nama"><span class="ikon">⌂</span>{{ $toko->nama_toko }}</div></div>
            <h1>Sistem Informasi Toko Bangunan</h1>
            <p style="color:#c9c6bf;max-width:440px">Kasir, stok, pengiriman, dan piutang proyek dalam satu aplikasi. Dirancang untuk cara kerja toko material di Indonesia.</p>
            <ul>
                <li>Jual per sak, batang, meter, kg, ons, dus, pick up, atau truk</li>
                <li>Harga berbeda untuk eceran, tukang, kontraktor, dan toko</li>
                <li>Surat jalan dengan pengiriman bertahap ke lokasi proyek</li>
                <li>Piutang tempo, giro mundur, dan batas kredit pelanggan</li>
                <li>Kartu stok, harga pokok rata-rata, dan laporan laba</li>
            </ul>
        </div>
        <small style="color:#8b8f96">Versi demo: semua data adalah contoh dan bisa direset kapan saja.</small>
    </div>
    <div class="kanan">
        <form class="form" method="post" action="{{ url('/masuk') }}" id="form-masuk">
            @csrf
            <h1 style="margin-bottom:4px">Masuk</h1>
            <p class="redup" style="margin-bottom:18px">Gunakan akun demo di bawah, atau isi manual.</p>
            @include('partials.flash')
            <div class="isian">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus>
            </div>
            <div class="isian">
                <label for="password">Kata sandi</label>
                <input type="password" name="password" id="password" required>
            </div>
            <button class="btn utama penuh besar" type="submit">Masuk</button>

            <div class="akun-demo">
                <small class="redup">Akun demo (kata sandi: <b>demo123</b>) — klik untuk langsung masuk:</small>
                @foreach ($akun as $a)
                    <button type="button" data-email="{{ $a->email }}">
                        <b>{{ $a->peran_label }} — {{ $a->name }}</b>
                        <small class="redup">{{ $a->email }}</small>
                    </button>
                @endforeach
            </div>
        </form>
    </div>
</div>
<script>
    document.querySelectorAll('.akun-demo button').forEach(function (b) {
        b.addEventListener('click', function () {
            document.getElementById('email').value = b.dataset.email;
            document.getElementById('password').value = 'demo123';
            document.getElementById('form-masuk').submit();
        });
    });
</script>
</body>
</html>
