<?php

namespace App\Services;

use App\Models\BarangSatuan;
use App\Models\Pembelian;
use App\Models\PembayaranHutang;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Nomor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PembelianService
{
    /**
     * Barang masuk dari supplier. Harga pokok (HPP) dihitung ulang dengan rata-rata tertimbang,
     * termasuk diskon faktur dan ongkos angkut yang dibagi sebanding nilai barang.
     */
    public static function simpan(array $data, User $user): Pembelian
    {
        $rows = collect($data['items'] ?? [])->filter(fn ($r) => angka($r['qty'] ?? 0) > 0);
        if ($rows->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'Belum ada barang yang dibeli.']);
        }
        $supplier = Supplier::find($data['supplier_id'] ?? null);
        if (! $supplier) {
            throw ValidationException::withMessages(['supplier_id' => 'Pilih supplier.']);
        }

        return DB::transaction(function () use ($data, $user, $rows, $supplier) {
            $tanggal = isset($data['tanggal']) ? Carbon::parse($data['tanggal']) : now();
            $satuan = BarangSatuan::with('barang')->findMany($rows->pluck('barang_satuan_id'))->keyBy('id');

            $items = $rows->map(function ($r) use ($satuan) {
                $s = $satuan->get($r['barang_satuan_id']);
                $qty = round(angka($r['qty']), 3);
                $harga = round(angka($r['harga'] ?? 0));

                return ['s' => $s, 'qty' => $qty, 'harga' => $harga, 'subtotal' => round($qty * $harga)];
            })->filter(fn ($r) => $r['s'])->values();

            $subtotal = $items->sum('subtotal');
            $diskon = min(round(angka($data['diskon'] ?? 0)), $subtotal);
            $angkut = round(angka($data['ongkos_angkut'] ?? 0));
            $total = $subtotal - $diskon + $angkut;
            $lunas = ($data['bayar'] ?? 'tempo') === 'lunas';

            $pembelian = Pembelian::create([
                'nomor' => Nomor::baru('pembelian', 'pembelian', $tanggal),
                'supplier_id' => $supplier->id,
                'no_faktur' => $data['no_faktur'] ?? null,
                'tanggal' => $tanggal->toDateString(),
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'ongkos_angkut' => $angkut,
                'total' => $total,
                'dibayar' => 0,
                'jatuh_tempo' => $lunas ? null : ($data['jatuh_tempo'] ?? null ?: $tanggal->copy()->addDays($supplier->tempo_hari)->toDateString()),
                'catatan' => $data['catatan'] ?? null,
                'user_id' => $user->id,
            ]);

            foreach ($items as $r) {
                $s = $r['s'];
                $b = $s->barang->fresh();
                $pembelian->items()->create([
                    'barang_id' => $b->id,
                    'barang_satuan_id' => $s->id,
                    'satuan' => $s->nama,
                    'isi' => $s->isi,
                    'qty' => $r['qty'],
                    'harga' => $r['harga'],
                    'subtotal' => $r['subtotal'],
                ]);

                $porsi = $subtotal > 0 ? $r['subtotal'] / $subtotal : 0;
                $biaya = $r['subtotal'] - $diskon * $porsi + $angkut * $porsi;
                $qtyDasar = $r['qty'] * $s->isi;
                $stokLama = max(0, $b->stok);
                $b->harga_pokok = round(($stokLama * $b->harga_pokok + $biaya) / max(0.001, $stokLama + $qtyDasar), 2);
                StokService::mutasi($b, $qtyDasar, 'masuk', $pembelian->nomor, 'Dari '.$supplier->nama, $tanggal, $user->id);
            }

            if ($lunas) {
                self::bayar($pembelian, ['jumlah' => $total, 'metode' => $data['metode'] ?? 'transfer', 'tanggal' => $tanggal], $user);
            }

            return $pembelian->fresh();
        });
    }

    public static function bayar(Pembelian $pembelian, array $data, User $user): PembayaranHutang
    {
        $jumlah = round(angka($data['jumlah'] ?? 0));
        if ($jumlah <= 0 || $jumlah > $pembelian->sisa + 0.5) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah harus antara 1 dan '.rupiah($pembelian->sisa).'.']);
        }
        $p = PembayaranHutang::create([
            'pembelian_id' => $pembelian->id,
            'tanggal' => isset($data['tanggal']) ? Carbon::parse($data['tanggal'])->toDateString() : today(),
            'jumlah' => $jumlah,
            'metode' => $data['metode'] ?? 'transfer',
            'keterangan' => $data['keterangan'] ?? null,
            'user_id' => $user->id,
        ]);
        $pembelian->update(['dibayar' => (float) $pembelian->pembayaran()->sum('jumlah')]);

        return $p;
    }
}
