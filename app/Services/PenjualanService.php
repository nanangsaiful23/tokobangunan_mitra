<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\BarangSatuan;
use App\Models\Giro;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Pengiriman;
use App\Models\Penjualan;
use App\Models\PenjualanItem;
use App\Models\User;
use App\Support\Nomor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenjualanService
{
    /**
     * Simpan transaksi dari kasir (penjualan atau penawaran).
     *
     * $data: jenis, pelanggan_id, proyek_id, tukang_id, items[{barang_satuan_id, qty, harga}],
     *        diskon, ongkir, cara_ambil, alamat_kirim, catatan, berlaku_sampai,
     *        bayar{metode: tunai|transfer|qris|tempo, jumlah (DP bila tempo), jatuh_tempo}, tanggal (opsional)
     */
    public static function simpan(array $data, User $user): Penjualan
    {
        return DB::transaction(function () use ($data, $user) {
            $tanggal = isset($data['tanggal']) ? Carbon::parse($data['tanggal']) : now();
            $jenis = ($data['jenis'] ?? 'penjualan') === 'penawaran' ? 'penawaran' : 'penjualan';
            $pelanggan = ! empty($data['pelanggan_id']) ? Pelanggan::findOrFail($data['pelanggan_id']) : null;
            $kategori = $pelanggan?->kategori ?? 'umum';
            $cara = in_array($data['cara_ambil'] ?? null, ['ambil', 'kirim', 'titip'], true) ? $data['cara_ambil'] : 'ambil';
            $pengaturan = Pengaturan::aktif();
            $batasNego = $pengaturan->batas_nego_persen / 100;

            $rows = collect($data['items'] ?? [])->filter(fn ($r) => angka($r['qty'] ?? 0) > 0);
            if ($rows->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Keranjang masih kosong.']);
            }

            $satuan = BarangSatuan::with('barang')->findMany($rows->pluck('barang_satuan_id'))->keyBy('id');
            $items = [];
            $errors = [];
            $kebutuhan = []; // barang_id => qty dasar

            foreach ($rows as $i => $r) {
                $s = $satuan->get($r['barang_satuan_id']);
                if (! $s) {
                    $errors["items.$i"] = 'Barang tidak ditemukan.';

                    continue;
                }
                $b = $s->barang;
                $qty = round(angka($r['qty']), 3);
                $normal = $s->harga($kategori);
                $harga = isset($r['harga']) && $r['harga'] !== '' ? round(angka($r['harga'])) : $normal;
                $hpp = round($b->harga_pokok * $s->isi, 2);
                $batas = max($hpp, $normal * (1 - $batasNego));

                if ($harga < $batas - 0.5 && ! $user->isPemilik()) {
                    $errors["items.$i"] = "Harga {$b->nama} (".rupiah($harga).'/'.$s->nama.') di bawah batas nego '
                        .rupiah(ceil($batas)).'. Perlu persetujuan pemilik.';
                }

                $kebutuhan[$b->id] = ($kebutuhan[$b->id] ?? 0) + $qty * $s->isi;
                $items[] = [
                    'barang' => $b,
                    'barang_satuan_id' => $s->id,
                    'satuan' => $s->nama,
                    'isi' => $s->isi,
                    'qty' => $qty,
                    'harga' => $harga,
                    'harga_normal' => $normal,
                    'subtotal' => round($qty * $harga),
                    'hpp' => $hpp,
                ];
            }

            if ($jenis === 'penjualan' && $cara === 'ambil') {
                foreach ($kebutuhan as $barangId => $butuh) {
                    $b = Barang::find($barangId);
                    if ($b->stok + 0.0005 < $butuh) {
                        $errors['stok_'.$barangId] = "Stok {$b->nama} tidak cukup untuk diambil sekarang (ada ".qty($b->stok)
                            ." {$b->satuan_dasar}). Pilih \"Dikirim\" atau \"Titip\" bila menunggu barang datang.";
                    }
                }
            }

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            $subtotal = array_sum(array_column($items, 'subtotal'));
            $diskon = min(round(angka($data['diskon'] ?? 0)), $subtotal);
            $ongkir = round(angka($data['ongkir'] ?? 0));
            $total = $subtotal - $diskon + $ongkir;

            $bayar = $data['bayar'] ?? [];
            $metode = $bayar['metode'] ?? 'tunai';
            $tempo = $jenis === 'penjualan' && $metode === 'tempo';
            $dibayar = $jenis === 'penawaran' ? 0 : ($tempo ? min(round(angka($bayar['jumlah'] ?? 0)), $total) : $total);

            if ($tempo) {
                if (! $pelanggan) {
                    throw ValidationException::withMessages(['bayar' => 'Pembayaran tempo harus memilih pelanggan terdaftar.']);
                }
                $piutangBaru = $pelanggan->piutang_saat_ini + ($total - $dibayar);
                if ($piutangBaru > $pelanggan->limit_kredit && ! $user->isPemilik()) {
                    throw ValidationException::withMessages(['bayar' => "Melebihi limit kredit {$pelanggan->nama}: piutang menjadi "
                        .rupiah($piutangBaru).', limit '.rupiah($pelanggan->limit_kredit).'. Perlu persetujuan pemilik.']);
                }
            }

            $tukangId = ! empty($data['tukang_id']) ? (int) $data['tukang_id'] : null;
            $persenKomisi = $tukangId ? $pengaturan->persen_komisi : 0;

            $penjualan = Penjualan::create([
                'nomor' => Nomor::baru($jenis, 'penjualan', $tanggal),
                'jenis' => $jenis,
                'tanggal' => $tanggal,
                'pelanggan_id' => $pelanggan?->id,
                'proyek_id' => $data['proyek_id'] ?? null ?: null,
                'kategori_harga' => $kategori,
                'tukang_id' => $tukangId,
                'persen_komisi' => $persenKomisi,
                'komisi' => round(($subtotal - $diskon) * $persenKomisi / 100),
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'ongkir' => $ongkir,
                'total' => $total,
                'dibayar' => 0,
                'jatuh_tempo' => $tempo
                    ? ($bayar['jatuh_tempo'] ?? null ?: $tanggal->copy()->addDays($pelanggan->tempo_hari ?: 14)->toDateString())
                    : null,
                'berlaku_sampai' => $jenis === 'penawaran'
                    ? ($data['berlaku_sampai'] ?? null ?: $tanggal->copy()->addDays(14)->toDateString())
                    : null,
                'cara_ambil' => $cara,
                'alamat_kirim' => $cara === 'kirim' ? ($data['alamat_kirim'] ?? null) : null,
                'catatan' => $data['catatan'] ?? null,
                'user_id' => $user->id,
            ]);

            foreach ($items as $it) {
                unset($it['barang']);
                $penjualan->items()->create($it + ['barang_id' => $satuan[$it['barang_satuan_id']]->barang_id]);
            }

            if ($dibayar > 0) {
                Pembayaran::create([
                    'penjualan_id' => $penjualan->id,
                    'tanggal' => $tanggal,
                    'jumlah' => $dibayar,
                    'metode' => $tempo ? ($bayar['metode_dp'] ?? 'tunai') : $metode,
                    'keterangan' => $tempo ? 'Uang muka (DP)' : 'Pembayaran di kasir',
                    'user_id' => $user->id,
                ]);
                $penjualan->update(['dibayar' => $dibayar]);
            }

            if ($jenis === 'penjualan' && $cara === 'ambil') {
                self::keluarkan($penjualan, $penjualan->items()->pluck('qty', 'id')->all(), [
                    'jenis' => 'ambil',
                    'tanggal' => $tanggal,
                    'status' => 'diterima',
                    'penerima' => $penjualan->nama_pelanggan,
                ], $user);
            }

            return $penjualan->fresh();
        });
    }

    /** Buat surat jalan / bukti ambil: barang keluar gudang sebanyak $qtyPerItem (satuan jual). */
    public static function keluarkan(Penjualan $penjualan, array $qtyPerItem, array $meta, User $user): Pengiriman
    {
        return DB::transaction(function () use ($penjualan, $qtyPerItem, $meta, $user) {
            $tanggal = isset($meta['tanggal']) ? Carbon::parse($meta['tanggal']) : now();
            $items = $penjualan->items()->with('barang')->get()->keyBy('id');
            $baris = [];
            $errors = [];

            foreach ($qtyPerItem as $itemId => $q) {
                $q = round(angka($q), 3);
                if ($q <= 0 || ! $items->has($itemId)) {
                    continue;
                }
                $it = $items[$itemId];
                if ($q > $it->sisa_keluar + 0.0005) {
                    $errors["qty.$itemId"] = "{$it->barang->nama}: maksimal ".qty($it->sisa_keluar)." {$it->satuan}.";

                    continue;
                }
                $butuh = $q * $it->isi;
                if ($it->barang->fresh()->stok + 0.0005 < $butuh) {
                    $errors["qty.$itemId"] = "Stok {$it->barang->nama} di gudang tidak cukup (ada ".qty($it->barang->fresh()->stok)
                        ." {$it->barang->satuan_dasar}).";

                    continue;
                }
                $baris[] = [$it, $q];
            }

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
            if (! $baris) {
                throw ValidationException::withMessages(['qty' => 'Isi jumlah barang yang dikirim / diambil.']);
            }

            $jenis = $meta['jenis'] ?? 'kirim';
            $pengiriman = Pengiriman::create([
                'nomor' => Nomor::baru('pengiriman', 'pengiriman', $tanggal),
                'penjualan_id' => $penjualan->id,
                'jenis' => $jenis,
                'tanggal' => $tanggal,
                'kendaraan_id' => $jenis === 'kirim' ? ($meta['kendaraan_id'] ?? null ?: null) : null,
                'sopir' => $jenis === 'kirim' ? ($meta['sopir'] ?? null) : null,
                'alamat' => $jenis === 'kirim' ? ($meta['alamat'] ?? $penjualan->alamat_kirim) : null,
                'status' => $jenis === 'ambil' ? 'diterima' : ($meta['status'] ?? 'dijadwalkan'),
                'penerima' => $meta['penerima'] ?? null,
                'diterima_at' => $jenis === 'ambil' ? $tanggal : ($meta['diterima_at'] ?? null),
                'catatan' => $meta['catatan'] ?? null,
                'user_id' => $user->id,
            ]);

            foreach ($baris as [$it, $q]) {
                $pengiriman->items()->create(['penjualan_item_id' => $it->id, 'qty' => $q]);
                $it->increment('qty_keluar', $q);
                StokService::mutasi(
                    $it->barang->fresh(),
                    -$q * $it->isi,
                    'keluar',
                    $pengiriman->nomor,
                    ($jenis === 'ambil' ? 'Diambil · ' : 'Dikirim · ').$penjualan->nomor.' · '.$penjualan->nama_pelanggan,
                    $tanggal,
                    $user->id,
                );
            }

            return $pengiriman;
        });
    }

    /** Catat pembayaran piutang. Metode giro => giro dicatat dulu, dianggap lunas setelah cair. */
    public static function bayar(Penjualan $penjualan, array $data, User $user): Pembayaran|Giro
    {
        $jumlah = round(angka($data['jumlah'] ?? 0));
        if ($jumlah <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Isi jumlah pembayaran.']);
        }
        $menungguGiro = (float) $penjualan->giro()->where('status', 'menunggu')->sum('nominal');
        if ($jumlah > $penjualan->sisa - $menungguGiro + 0.5) {
            throw ValidationException::withMessages(['jumlah' => 'Melebihi sisa tagihan '.rupiah($penjualan->sisa - $menungguGiro).'.']);
        }
        $tanggal = isset($data['tanggal']) ? Carbon::parse($data['tanggal']) : now();

        return DB::transaction(function () use ($penjualan, $data, $user, $jumlah, $tanggal) {
            if (($data['metode'] ?? 'tunai') === 'giro') {
                if (empty($data['giro_nomor']) || empty($data['giro_jatuh_tempo'])) {
                    throw ValidationException::withMessages(['giro_nomor' => 'Isi nomor dan tanggal jatuh tempo giro.']);
                }

                return Giro::create([
                    'pelanggan_id' => $penjualan->pelanggan_id,
                    'penjualan_id' => $penjualan->id,
                    'nomor' => $data['giro_nomor'],
                    'bank' => $data['giro_bank'] ?? '-',
                    'nominal' => $jumlah,
                    'tanggal_terima' => $tanggal->toDateString(),
                    'jatuh_tempo' => $data['giro_jatuh_tempo'],
                    'status' => 'menunggu',
                ]);
            }

            $p = Pembayaran::create([
                'penjualan_id' => $penjualan->id,
                'tanggal' => $tanggal,
                'jumlah' => $jumlah,
                'metode' => $data['metode'] ?? 'tunai',
                'keterangan' => $data['keterangan'] ?? 'Pelunasan piutang',
                'user_id' => $user->id,
            ]);
            $penjualan->hitungUlangDibayar();

            return $p;
        });
    }

    public static function cairkanGiro(Giro $giro, User $user, ?Carbon $tanggal = null): void
    {
        DB::transaction(function () use ($giro, $user, $tanggal) {
            $tanggal ??= now();
            $giro->update(['status' => 'cair', 'tanggal_proses' => $tanggal->toDateString()]);
            Pembayaran::create([
                'penjualan_id' => $giro->penjualan_id,
                'tanggal' => $tanggal,
                'jumlah' => $giro->nominal,
                'metode' => 'giro',
                'giro_id' => $giro->id,
                'keterangan' => "Giro {$giro->bank} {$giro->nomor} cair",
                'user_id' => $user->id,
            ]);
            $giro->penjualan->hitungUlangDibayar();
        });
    }

    /** Penawaran disetujui => menjadi penjualan (nomor baru, harga tetap seperti penawaran). */
    public static function jadikanPenjualan(Penjualan $penawaran, User $user, ?Carbon $tanggal = null): Penjualan
    {
        return DB::transaction(function () use ($penawaran, $user, $tanggal) {
            $tanggal ??= now();
            $tempo = $penawaran->pelanggan?->tempo_hari;
            $penawaran->update([
                'nomor_penawaran' => $penawaran->nomor,
                'nomor' => Nomor::baru('penjualan', 'penjualan', $tanggal),
                'jenis' => 'penjualan',
                'tanggal' => $tanggal,
                'jatuh_tempo' => $tempo ? $tanggal->copy()->addDays($tempo)->toDateString() : $tanggal->toDateString(),
                'cara_ambil' => $penawaran->cara_ambil === 'ambil' ? 'titip' : $penawaran->cara_ambil,
                'user_id' => $user->id,
            ]);

            return $penawaran->fresh();
        });
    }

    /** Batalkan penjualan: barang yang sudah keluar dikembalikan ke stok. */
    public static function batal(Penjualan $penjualan, string $alasan, User $user, ?Carbon $tanggal = null): void
    {
        DB::transaction(function () use ($penjualan, $alasan, $user, $tanggal) {
            $tanggal ??= now();
            foreach ($penjualan->items()->with('barang')->get() as $it) {
                if ($it->qty_keluar > 0) {
                    StokService::mutasi($it->barang, $it->qty_keluar * $it->isi, 'masuk', $penjualan->nomor,
                        'Kembali ke stok karena transaksi dibatalkan', $tanggal, $user->id);
                }
            }
            $penjualan->giro()->where('status', 'menunggu')->update(['status' => 'ditolak', 'tanggal_proses' => $tanggal->toDateString()]);
            $penjualan->update(['batal_at' => $tanggal, 'alasan_batal' => $alasan]);
        });
    }

    /** Daftar barang + satuan + harga untuk layar kasir (dipakai JavaScript). */
    public static function katalog(): array
    {
        return Barang::query()->where('aktif', true)->withDipesan()
            ->with(['satuan', 'kategori'])->orderBy('nama')->get()
            ->map(fn (Barang $b) => [
                'id' => $b->id,
                'kode' => $b->kode,
                'nama' => $b->nama,
                'merek' => $b->merek,
                'kategori' => $b->kategori->nama,
                'kategori_id' => $b->kategori_barang_id,
                'dasar' => $b->satuan_dasar,
                'stok' => $b->stok,
                'tersedia' => round($b->stok - (float) $b->dipesan, 3),
                'hpp' => $b->harga_pokok,
                'ket' => $b->keterangan,
                'satuan' => $b->satuan->map(fn ($s) => [
                    'id' => $s->id,
                    'nama' => $s->nama,
                    'isi' => $s->isi,
                    'utama' => $s->utama,
                    'harga' => [
                        'umum' => $s->harga_umum,
                        'tukang' => $s->harga_tukang,
                        'proyek' => $s->harga_proyek,
                        'grosir' => $s->harga_grosir,
                    ],
                ])->values(),
            ])->values()->all();
    }
}
