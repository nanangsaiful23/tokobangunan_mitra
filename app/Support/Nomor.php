<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Nomor dokumen berurutan per bulan, contoh: PJ-2612-0001. */
class Nomor
{
    public const PREFIX = [
        'penjualan' => 'PJ',
        'penawaran' => 'PN',
        'pengiriman' => 'SJ',
        'pembelian' => 'PB',
    ];

    public static function baru(string $jenis, string $tabel, ?Carbon $tanggal = null): string
    {
        $awal = self::PREFIX[$jenis].'-'.($tanggal ?? now())->format('ym').'-';
        $terakhir = DB::table($tabel)->where('nomor', 'like', $awal.'%')->max('nomor');
        $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $awal.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }
}
