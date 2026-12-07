<?php

/*
 | Fungsi bantu kecil yang dipakai di seluruh aplikasi (format Indonesia).
 */

use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    function rupiah(int|float|string|null $n, bool $prefix = true): string
    {
        $teks = number_format(round((float) $n), 0, ',', '.');

        return $prefix ? 'Rp '.$teks : $teks;
    }
}

if (! function_exists('angka')) {
    /** "1.250.000" / "2,5" / 2.5 => float. Format Indonesia: titik ribuan, koma desimal. */
    function angka(mixed $nilai): float
    {
        if (is_int($nilai) || is_float($nilai)) {
            return (float) $nilai;
        }
        $s = trim((string) $nilai);
        if ($s === '') {
            return 0;
        }
        $s = str_replace(['Rp', ' '], '', $s);
        $s = str_replace('.', '', $s);
        $s = str_replace(',', '.', $s);

        return is_numeric($s) ? (float) $s : 0;
    }
}

if (! function_exists('qty')) {
    /** 2.5 => "2,5", 1000 => "1.000", 0.125 => "0,125" */
    function qty(int|float|string|null $n): string
    {
        $n = (float) $n;
        $desimal = abs($n - round($n)) < 0.0005 ? 0 : 3;
        $teks = number_format($n, $desimal, ',', '.');

        return $desimal ? rtrim(rtrim($teks, '0'), ',') : $teks;
    }
}

if (! function_exists('nama_bulan')) {
    function nama_bulan(int $bulan, bool $singkat = false): string
    {
        $nama = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
            'Agustus', 'September', 'Oktober', 'November', 'Desember'][$bulan] ?? '';

        return $singkat ? substr($nama, 0, 3) : $nama;
    }
}

if (! function_exists('tanggal_id')) {
    /** "2026-12-06" => "6 Des 2026" (singkat) atau "Minggu, 6 Desember 2026" */
    function tanggal_id(Carbon|string|null $tgl, bool $panjang = false, bool $jam = false): string
    {
        if (! $tgl) {
            return '-';
        }
        $t = $tgl instanceof Carbon ? $tgl : Carbon::parse($tgl);
        $hari = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'][$t->dayOfWeekIso];
        $teks = $panjang
            ? $hari.', '.$t->day.' '.nama_bulan($t->month).' '.$t->year
            : $t->day.' '.nama_bulan($t->month, true).' '.$t->year;

        return $jam ? $teks.' '.$t->format('H:i') : $teks;
    }
}

if (! function_exists('hari_lalu')) {
    /** Label relatif singkat: "hari ini", "kemarin", "5 hari lalu", "3 hari lagi". */
    function hari_lalu(Carbon|string|null $tgl): string
    {
        if (! $tgl) {
            return '-';
        }
        $t = ($tgl instanceof Carbon ? $tgl->copy() : Carbon::parse($tgl))->startOfDay();
        $selisih = (int) now()->startOfDay()->diffInDays($t, false);

        return match (true) {
            $selisih === 0 => 'hari ini',
            $selisih === -1 => 'kemarin',
            $selisih === 1 => 'besok',
            $selisih < 0 => abs($selisih).' hari lalu',
            default => $selisih.' hari lagi',
        };
    }
}

if (! function_exists('wa_link')) {
    /** "0812-3456-7890" => "https://wa.me/6281234567890" */
    function wa_link(?string $no, string $pesan = ''): ?string
    {
        $angka = preg_replace('/\D/', '', (string) $no);
        if (strlen($angka) < 9) {
            return null;
        }
        if (str_starts_with($angka, '0')) {
            $angka = '62'.substr($angka, 1);
        }

        return 'https://wa.me/'.$angka.($pesan ? '?text='.rawurlencode($pesan) : '');
    }
}

if (! function_exists('badge')) {
    function badge(string $teks, string $warna = ''): \Illuminate\Support\HtmlString
    {
        return new \Illuminate\Support\HtmlString('<span class="badge '.e($warna).'">'.e($teks).'</span>');
    }
}

if (! function_exists('badge_bayar')) {
    /** Status bayar untuk Penjualan / Pembelian. */
    function badge_bayar($dok): \Illuminate\Support\HtmlString
    {
        if (($dok->is_batal ?? false)) {
            return badge('Batal');
        }
        if (($dok->is_penawaran ?? false)) {
            return ($dok->berlaku_sampai && $dok->berlaku_sampai->lt(today())) ? badge('Kedaluwarsa') : badge('Penawaran', 'biru');
        }

        return match (true) {
            $dok->status_bayar === 'lunas' => badge('Lunas', 'hijau'),
            $dok->terlambat => badge('Terlambat', 'merah'),
            $dok->status_bayar === 'sebagian' => badge('Sebagian', 'kuning'),
            default => badge($dok->jatuh_tempo ? 'Tempo' : 'Belum', 'oranye'),
        };
    }
}

if (! function_exists('badge_kirim')) {
    function badge_kirim(string $status, string $cara = 'kirim'): \Illuminate\Support\HtmlString
    {
        return match ($status) {
            'selesai' => badge($cara === 'ambil' ? 'Diambil' : 'Selesai', 'hijau'),
            'sebagian' => badge('Sebagian keluar', 'kuning'),
            default => badge($cara === 'titip' ? 'Titip' : 'Belum dikirim', 'oranye'),
        };
    }
}
