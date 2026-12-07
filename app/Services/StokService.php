<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\MutasiStok;
use Illuminate\Support\Carbon;

/** Satu-satunya pintu perubahan stok: selalu meninggalkan jejak di kartu stok (mutasi_stok). */
class StokService
{
    public static function mutasi(
        Barang $barang,
        float $qtyDasar,
        string $jenis,
        ?string $referensi = null,
        ?string $keterangan = null,
        ?Carbon $tanggal = null,
        ?int $userId = null,
    ): MutasiStok {
        $barang->stok = round($barang->stok + $qtyDasar, 3);
        $barang->save();

        return MutasiStok::create([
            'barang_id' => $barang->id,
            'tanggal' => $tanggal ?? now(),
            'jenis' => $jenis,
            'qty' => round($qtyDasar, 3),
            'stok_akhir' => $barang->stok,
            'referensi' => $referensi,
            'keterangan' => $keterangan,
            'user_id' => $userId ?? auth()->id(),
        ]);
    }

    /** Stok opname: set stok fisik hasil hitung, selisihnya dicatat sebagai penyesuaian. */
    public static function opname(Barang $barang, float $stokFisik, ?string $keterangan = null, ?int $userId = null): ?MutasiStok
    {
        $selisih = round($stokFisik - $barang->stok, 3);
        if (abs($selisih) < 0.0005) {
            return null;
        }

        return self::mutasi($barang, $selisih, 'penyesuaian', 'OPNAME', $keterangan ?: 'Stok opname', null, $userId);
    }
}
