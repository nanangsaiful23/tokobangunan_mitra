<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\BarangSatuan;
use App\Models\Giro;
use App\Models\KategoriBarang;
use App\Models\Kendaraan;
use App\Models\Pelanggan;
use App\Models\Pembelian;
use App\Models\Pengaturan;
use App\Models\Penjualan;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PembelianService;
use App\Services\PenjualanService;
use App\Services\StokService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mengisi data contoh yang "hidup": master barang + riwayat transaksi beberapa minggu terakhir
 * (penjualan eceran, tukang, proyek, grosir; pengiriman bertahap; piutang, giro; pembelian & hutang).
 * Simulasi berjalan hari demi hari dan memakai service yang sama dengan aplikasi,
 * sehingga stok, kartu stok, HPP, dan piutang selalu konsisten.
 */
class DemoSeeder extends Seeder
{
    /** @var array<string, array<int, array{0: Carbon, 1: string, 2: callable}>> */
    private array $agenda = [];

    /** @var array<string, Barang> */
    private array $barang = [];

    /** @var array<string, array<string, BarangSatuan>> */
    private array $satuan = [];

    private array $info = []; // kode => [hpp, normal, minimum, supplier_key]

    private array $supplier = []; // key => Supplier

    private array $pelanggan = []; // kategori => Pelanggan[]

    private array $kendaraan = [];

    private User $pemilik;

    private User $kasir;

    private User $gudang;

    private Carbon $sekarang;

    private float $faktorBesi = 1.0;

    /** Urutan giro yang sudah jatuh tempo; giro ke-2 selalu ditolak agar contohnya ada. */
    private int $giroJatuh = 0;

    /** Barang yang sengaja tidak di-restock di akhir periode supaya muncul peringatan stok menipis. */
    private const SENGAJA_MENIPIS = ['SMN-004', 'LST-002', 'KRM-005', 'BSI-007', 'CAT-004'];

    public function run(): void
    {
        mt_srand(20261207);
        $this->sekarang = now();
        $hari = max(3, (int) env('DEMO_HARI', 75));
        $mulai = today()->subDays($hari);

        DB::transaction(function () use ($mulai, $hari) {
            $this->master($mulai);
            for ($i = 0; $i <= $hari; $i++) {
                $tgl = $mulai->copy()->addDays($i);
                $this->rencanaHarian($tgl, $i, $hari);
                $this->jalankanAgenda($tgl);
            }
            $this->jalankanAgenda(today()->addDay());
            $this->rapikan();
        });
    }

    // ------------------------------------------------------------------ master data

    private function master(Carbon $mulai): void
    {
        Pengaturan::create(DataDemo::TOKO);

        foreach (DataDemo::PENGGUNA as [$nama, $email, $peran]) {
            $u = User::create(['name' => $nama, 'email' => $email, 'peran' => $peran, 'password' => 'demo123']);
            $this->{$peran === 'pemilik' ? 'pemilik' : ($peran === 'kasir' ? 'kasir' : 'gudang')} = $u;
        }

        foreach (DataDemo::KENDARAAN as [$nama, $nopol, $kapasitas, $sopir]) {
            $this->kendaraan[] = Kendaraan::create(compact('nama', 'nopol', 'kapasitas', 'sopir'));
        }

        foreach (DataDemo::SUPPLIER as $key => [$nama, $kontak, $telepon, $alamat, $produk, $tempo]) {
            $this->supplier[$key] = Supplier::create([
                'nama' => $nama, 'kontak' => $kontak, 'telepon' => $telepon, 'alamat' => $alamat,
                'produk' => $produk, 'tempo_hari' => $tempo,
            ]);
        }

        $urut = 0;
        foreach (DataDemo::BARANG as $namaKategori => $daftar) {
            $kategori = KategoriBarang::create(['nama' => $namaKategori, 'urutan' => ++$urut]);
            foreach ($daftar as [$kode, $nama, $merek, $dasar, $hpp, $normal, $min, $lokasi, $satuanList, $ket]) {
                $b = Barang::create([
                    'kode' => $kode, 'nama' => $nama, 'kategori_barang_id' => $kategori->id, 'merek' => $merek,
                    'satuan_dasar' => $dasar, 'stok' => 0, 'stok_minimum' => $min, 'harga_pokok' => $hpp,
                    'lokasi' => $lokasi, 'keterangan' => $ket,
                ]);
                foreach ($satuanList as $idx => [$sNama, $isi, $harga]) {
                    $hppSatuan = $hpp * $isi;
                    $this->satuan[$kode][$sNama] = $b->satuan()->create([
                        'nama' => $sNama, 'isi' => $isi, 'utama' => $idx === 0,
                        'harga_umum' => $harga,
                        'harga_tukang' => $this->turunan($harga, 3, $hppSatuan),
                        'harga_proyek' => $this->turunan($harga, 5, $hppSatuan),
                        'harga_grosir' => $this->turunan($harga, 7, $hppSatuan),
                    ]);
                }
                $this->barang[$kode] = $b;
                $this->info[$kode] = [$hpp, $normal, $min, DataDemo::KATEGORI[$namaKategori]];

                $awal = $normal * 1.4;
                $awal = $awal >= 50 ? round($awal / 5) * 5 : round($awal);
                StokService::mutasi($b, $awal, 'saldo_awal', 'SALDO-AWAL', 'Stok awal saat mulai memakai aplikasi',
                    $mulai->copy()->setTime(7, 0), $this->pemilik->id);
            }
        }

        $no = 0;
        foreach (DataDemo::PELANGGAN as [$nama, $kategori, $telepon, $alamat, $limit, $tempo, $catatan, $proyek]) {
            $p = Pelanggan::create([
                'kode' => 'PLG-'.str_pad((string) ++$no, 3, '0', STR_PAD_LEFT),
                'nama' => $nama, 'kategori' => $kategori, 'telepon' => $telepon, 'alamat' => $alamat,
                'limit_kredit' => $limit, 'tempo_hari' => $tempo, 'catatan' => $catatan,
            ]);
            foreach ($proyek as [$pNama, $pAlamat]) {
                $p->proyek()->create(['nama' => $pNama, 'alamat' => $pAlamat]);
            }
            $this->pelanggan[$kategori][] = $p;
        }
    }

    /** Harga turunan untuk tukang/proyek/grosir, dibulatkan dan tetap di atas HPP. */
    private function turunan(float $harga, float $persen, float $hpp): float
    {
        $bulat = $harga >= 100000 ? 500 : ($harga >= 10000 ? 100 : ($harga >= 1000 ? 50 : 10));
        $h = round($harga * (1 - $persen / 100) / $bulat) * $bulat;

        return max($h, ceil($hpp * 1.02 / $bulat) * $bulat);
    }

    // ------------------------------------------------------------------ penjadwalan

    private function jadwalkan(Carbon $waktu, string $jenis, callable $fn): void
    {
        $this->agenda[$waktu->toDateString()][] = [$waktu->copy(), $jenis, $fn];
    }

    private function jalankanAgenda(Carbon $tgl): void
    {
        $key = $tgl->toDateString();
        $batasKirim = today()->addDay()->endOfDay();
        while (! empty($this->agenda[$key])) {
            usort($this->agenda[$key], fn ($a, $b) => $a[0] <=> $b[0]);
            [$waktu, $jenis, $fn] = array_shift($this->agenda[$key]);
            if ($waktu->gt($this->sekarang) && ($jenis !== 'kirim' || $waktu->gt($batasKirim))) {
                continue; // belum terjadi
            }
            try {
                $fn($waktu);
            } catch (ValidationException) {
                // transaksi yang tidak memungkinkan (stok/limit) dilewati, sama seperti di dunia nyata
            }
        }
        unset($this->agenda[$key]);
    }

    private function rencanaHarian(Carbon $tgl, int $i, int $hari): void
    {
        $minggu = $tgl->isSunday();
        $sabtu = $tgl->isSaturday();

        if (in_array($tgl->dayOfWeekIso, [1, 4]) && $i > 0) {
            $this->jadwalkan($tgl->copy()->setTime(8, 0), 'beli', fn ($t) => $this->restock($t, $hari - $i));
        }
        if ($i === $hari - 20) {
            $this->jadwalkan($tgl->copy()->setTime(7, 15), 'harga', fn () => $this->hargaBesiNaik());
        }
        if ($i === $hari - 25) {
            $this->jadwalkan($tgl->copy()->setTime(16, 45), 'opname', fn ($t) => $this->opname($t));
        }

        $jumlah = $minggu ? mt_rand(3, 6) : ($sabtu ? mt_rand(12, 18) : mt_rand(9, 15));
        for ($n = 0; $n < $jumlah; $n++) {
            $menit = $minggu ? mt_rand(0, 240) : mt_rand(0, 540);
            $t = $tgl->copy()->setTime(7, 30)->addMinutes($menit)->addSeconds(mt_rand(0, 59));
            $this->jadwalkan($t, 'jual', fn ($w) => $this->jual($w));
        }

        if ($i >= $hari - 12 && mt_rand(1, 100) <= 40) {
            $this->jadwalkan($tgl->copy()->setTime(mt_rand(9, 15), mt_rand(0, 59)), 'penawaran', fn ($t) => $this->penawaran($t));
        }
        if (in_array($i, [$hari - 40, $hari - 33])) {
            $this->jadwalkan($tgl->copy()->setTime(10, mt_rand(0, 59)), 'penawaran', fn ($t) => $this->penawaran($t));
        }
        if (in_array($i, [$hari - 50, $hari - 18])) {
            $this->jadwalkan($tgl->copy()->setTime(11, mt_rand(0, 59)), 'jual', fn ($t) => $this->jualLaluBatal($t));
        }
    }

    // ------------------------------------------------------------------ penjualan

    private function jual(Carbon $t, ?string $tipe = null): ?Penjualan
    {
        $tipe ??= $this->bobot(['walkin' => 55, 'umum' => 12, 'tukang' => 24, 'proyek' => 5, 'grosir' => 4]);

        return match ($tipe) {
            'proyek' => $this->jualProyek($t),
            'grosir' => $this->jualGrosir($t),
            default => $this->jualEceran($t, $tipe),
        };
    }

    private function jualEceran(Carbon $t, string $tipe): ?Penjualan
    {
        $pola = $tipe === 'walkin' ? 'walkin' : $tipe;
        $keranjang = $this->keranjang($this->bobot(DataDemo::POLA[$pola]));
        $perluKirim = $this->perluKirim($keranjang);

        $pelanggan = match ($tipe) {
            'tukang' => $this->acakDari($this->pelanggan['tukang']),
            'umum' => $this->acakDari($this->pelanggan['umum']),
            default => $perluKirim ? $this->acakDari($this->pelanggan['umum']) : null,
        };

        $cara = 'ambil';
        if ($perluKirim || ($pelanggan && mt_rand(1, 100) <= 12)) {
            $cara = 'kirim';
        } elseif ($tipe === 'tukang' && mt_rand(1, 100) <= 12) {
            $cara = 'titip';
        }
        if ($cara === 'ambil') {
            $keranjang = $this->sesuaikanStok($keranjang);
            if (! $keranjang) {
                return null;
            }
        }

        $kategori = $pelanggan?->kategori ?? 'umum';
        $estimasi = $this->estimasi($keranjang, $kategori);
        $metode = $this->bobot(['tunai' => 62, 'qris' => 22, 'transfer' => 16]);
        if ($tipe === 'tukang' && mt_rand(1, 100) <= 35) {
            $metode = 'tempo';
        }
        if ($pelanggan && $pelanggan->limit_kredit > 0 && $tipe === 'umum' && mt_rand(1, 100) <= 40) {
            $metode = 'tempo';
        }

        $data = [
            'tanggal' => $t,
            'pelanggan_id' => $pelanggan?->id,
            'tukang_id' => $tipe !== 'tukang' && $pelanggan && $estimasi > 750000 && mt_rand(1, 100) <= 35
                ? $this->acakDari($this->pelanggan['tukang'])->id : null,
            'items' => $this->baris($keranjang, $kategori, false),
            'cara_ambil' => $cara,
            'alamat_kirim' => $cara === 'kirim' ? $pelanggan?->alamat : null,
            'ongkir' => $cara === 'kirim' ? $this->acakDari([0, 25000, 35000, 50000, 75000]) : 0,
            'bayar' => ['metode' => $metode, 'jumlah' => 0],
        ];

        try {
            $p = PenjualanService::simpan($data, $this->kasir);
        } catch (ValidationException $e) {
            if ($metode !== 'tempo') {
                throw $e;
            }
            $data['bayar'] = ['metode' => 'tunai'];
            $p = PenjualanService::simpan($data, $this->kasir);
        }

        $this->tindakLanjut($p, $t, $tipe === 'walkin' ? 'umum' : $tipe);

        return $p;
    }

    private function jualProyek(Carbon $t, bool $dariPenawaran = true): ?Penjualan
    {
        $pelanggan = $this->acakDari($this->pelanggan['proyek']);
        $proyek = $pelanggan->proyek->isEmpty() ? null : $this->acakDari($pelanggan->proyek->all());
        $data = $this->dataProyek($t, $pelanggan, $proyek);

        $dp = mt_rand(1, 100) <= 40 ? round($this->estimasiData($data) * mt_rand(20, 30) / 100, -5) : 0;
        $data['bayar'] = ['metode' => 'tempo', 'jumlah' => $dp, 'metode_dp' => 'transfer'];

        if ($dariPenawaran && mt_rand(1, 100) <= 35) {
            $tglPenawaran = $t->copy()->subDays(mt_rand(3, 7))->setTime(mt_rand(9, 15), mt_rand(0, 59));
            $penawaran = PenjualanService::simpan(['jenis' => 'penawaran', 'tanggal' => $tglPenawaran,
                'catatan' => 'Harga berlaku 14 hari. Sudah termasuk ongkos kirim ke lokasi proyek.'] + $data, $this->pemilik);
            $p = PenjualanService::jadikanPenjualan($penawaran, $this->pemilik, $t);
            $p->update(['cara_ambil' => 'kirim']);
            if ($dp > 0) {
                PenjualanService::bayar($p, ['jumlah' => $dp, 'metode' => 'transfer', 'tanggal' => $t,
                    'keterangan' => 'Uang muka (DP)'], $this->pemilik);
            }
        } else {
            $p = PenjualanService::simpan($data, $this->pemilik);
        }

        $this->tindakLanjut($p->fresh(), $t, 'proyek');

        return $p;
    }

    private function dataProyek(Carbon $t, Pelanggan $pelanggan, $proyek): array
    {
        $keranjang = $this->keranjang($this->bobot(DataDemo::POLA['proyek']), true);
        if (mt_rand(1, 100) <= 30) {
            $keranjang = array_merge($keranjang, $this->keranjang($this->bobot(DataDemo::POLA['proyek']), true));
        }
        $individu = str_starts_with($pelanggan->nama, 'Bpk.') || str_starts_with($pelanggan->nama, 'Ibu');

        return [
            'tanggal' => $t,
            'pelanggan_id' => $pelanggan->id,
            'proyek_id' => $proyek?->id,
            'tukang_id' => $individu && mt_rand(1, 100) <= 60 ? $this->pelanggan['tukang'][1]->id : null,
            'items' => $this->baris($this->gabung($keranjang), $pelanggan->kategori, true),
            'cara_ambil' => 'kirim',
            'alamat_kirim' => $proyek?->alamat ?? $pelanggan->alamat,
            'ongkir' => 0,
            'catatan' => $proyek ? 'Kirim ke lokasi proyek: '.$proyek->nama : null,
        ];
    }

    private function jualGrosir(Carbon $t): ?Penjualan
    {
        $pelanggan = $this->acakDari($this->pelanggan['grosir']);
        $keranjang = $this->keranjang('grosir');
        $p = PenjualanService::simpan([
            'tanggal' => $t,
            'pelanggan_id' => $pelanggan->id,
            'items' => $this->baris($keranjang, 'grosir', true),
            'cara_ambil' => 'kirim',
            'alamat_kirim' => $pelanggan->alamat,
            'bayar' => ['metode' => 'tempo', 'jumlah' => 0],
        ], $this->pemilik);
        $this->tindakLanjut($p, $t, 'grosir');

        return $p;
    }

    private function penawaran(Carbon $t): void
    {
        if (mt_rand(1, 100) <= 75) {
            $pelanggan = $this->acakDari($this->pelanggan['proyek']);
            $data = $this->dataProyek($t, $pelanggan, $pelanggan->proyek->isEmpty() ? null : $this->acakDari($pelanggan->proyek->all()));
        } else {
            $pelanggan = $this->acakDari($this->pelanggan['grosir']);
            $data = ['tanggal' => $t, 'pelanggan_id' => $pelanggan->id, 'cara_ambil' => 'kirim',
                'alamat_kirim' => $pelanggan->alamat, 'items' => $this->baris($this->keranjang('grosir'), 'grosir', true)];
        }
        $data['jenis'] = 'penawaran';
        $data['catatan'] = 'Harga berlaku 14 hari. Stok besi & semen mengikuti ketersediaan gudang.';
        PenjualanService::simpan($data, $this->pemilik);
    }

    private function jualLaluBatal(Carbon $t): void
    {
        $p = $this->jualEceran($t, 'walkin');
        if ($p) {
            PenjualanService::batal($p, $this->acakDari(['Salah input barang, pelanggan ganti ukuran', 'Pelanggan batal, uang dikembalikan']),
                $this->pemilik, $t->copy()->addMinutes(mt_rand(5, 25)));
        }
    }

    /** Jadwalkan pengiriman, pengambilan bertahap, dan pembayaran piutang setelah transaksi. */
    private function tindakLanjut(Penjualan $p, Carbon $t, string $tipe): void
    {
        if ($p->cara_ambil === 'kirim') {
            $this->jadwalKirim($p, $t, $tipe);
        } elseif ($p->cara_ambil === 'titip') {
            $kali = mt_rand(2, 3);
            foreach ([mt_rand(1, 4), mt_rand(5, 10), mt_rand(11, 20)] as $j => $hari) {
                if ($j >= $kali) {
                    break;
                }
                $w = $t->copy()->addDays($hari)->setTime(mt_rand(7, 15), mt_rand(0, 59));
                $this->jadwalkan($w, 'ambil', fn ($w) => $this->keluar($p->id, $w, 'ambil', $j, $kali));
            }
        }

        if ($p->sisa > 0 && $p->jatuh_tempo) {
            $this->jadwalBayar($p, $t, $tipe);
        }
    }

    private function jadwalKirim(Penjualan $p, Carbon $t, string $tipe): void
    {
        $kali = $tipe === 'proyek' ? $this->bobot([1 => 35, 2 => 40, 3 => 25]) : 1;
        if ($tipe === 'proyek') {
            $hari = [mt_rand(0, 1), mt_rand(2, 5), mt_rand(6, 12)];
            foreach (range(0, $kali - 1) as $j) {
                $w = $t->copy()->addDays($hari[$j])->setTime(mt_rand(8, 13), mt_rand(0, 59));
                if ($w->lt($t)) {
                    $w = $t->copy()->addHours(2);
                }
                $this->jadwalkan($w, 'kirim', fn ($w) => $this->keluar($p->id, $w, 'kirim', $j, $kali));
            }

            return;
        }
        $w = $t->hour < 14
            ? $t->copy()->addMinutes(mt_rand(60, 180))
            : $t->copy()->addDay()->setTime(mt_rand(8, 10), mt_rand(0, 59));
        if ($tipe === 'grosir') {
            $w = $t->copy()->addDay()->setTime(mt_rand(8, 11), mt_rand(0, 59));
        }
        $this->jadwalkan($w, 'kirim', fn ($w) => $this->keluar($p->id, $w, 'kirim', 0, 1));
    }

    /** Eksekusi pengiriman ke-$j dari $kali (bagian proporsional, terakhir = sisa). */
    private function keluar(int $penjualanId, Carbon $w, string $jenis, int $j, int $kali, int $coba = 0): void
    {
        $p = Penjualan::with('items.barang')->find($penjualanId);
        if (! $p || $p->is_batal) {
            return;
        }
        $qty = [];
        $berat = false;
        foreach ($p->items as $it) {
            if ($it->sisa_keluar <= 0) {
                continue;
            }
            if ($j >= $kali - 1) {
                $q = $it->sisa_keluar;
            } else {
                $langkah = floor($it->qty) == $it->qty ? 1 : 0.5;
                $q = min($it->sisa_keluar, max($langkah, round($it->qty / $kali / $langkah) * $langkah));
            }
            $qty[$it->id] = $q;
            $berat = $berat || $it->satuan === 'truk' || $it->satuan === 'palet'
                || ($it->qty * $it->isi >= 40 && str_starts_with($it->barang->kode, 'SMN'))
                || ($q >= 60 && str_starts_with($it->barang->kode, 'BSI'));
        }
        if (! $qty) {
            return;
        }

        $meta = ['jenis' => $jenis, 'tanggal' => $w, 'penerima' => $p->pelanggan?->nama];
        if ($jenis === 'kirim') {
            $k = $berat ? $this->kendaraan[2] : $this->kendaraan[mt_rand(0, 1)];
            $meta += ['kendaraan_id' => $k->id, 'sopir' => $k->sopir, 'alamat' => $p->alamat_kirim];
            if ($w->gt($this->sekarang)) {
                $meta['status'] = 'dijadwalkan';
                $meta['penerima'] = null;
            } elseif ($w->copy()->addHours(2)->gt($this->sekarang)) {
                $meta['status'] = 'dikirim';
                $meta['penerima'] = null;
            } else {
                $meta['status'] = 'diterima';
                $meta['diterima_at'] = $w->copy()->addMinutes(mt_rand(35, 150));
                $meta['penerima'] = $p->proyek_id ? $this->acakDari(DataDemo::PENERIMA) : ($p->pelanggan?->nama ?? 'Ybs');
            }
        }

        try {
            PenjualanService::keluarkan($p, $qty, $meta, $this->gudang);
        } catch (ValidationException $e) {
            if ($coba < 4) { // stok belum datang: kirim ulang besok
                $besok = $w->copy()->addDay()->setTime(9, mt_rand(0, 59));
                $this->jadwalkan($besok, $jenis === 'kirim' ? 'kirim' : 'ambil',
                    fn ($b) => $this->keluar($penjualanId, $b, $jenis, $j, $kali, $coba + 1));
            }
        }
    }

    private function jadwalBayar(Penjualan $p, Carbon $t, string $tipe): void
    {
        $jt = $p->jatuh_tempo->copy()->setTime(mt_rand(9, 15), mt_rand(0, 59));
        $r = mt_rand(1, 100);
        $bayar = fn (Carbon $w, ?float $porsi = null, string $metode = 'transfer') => $this->jadwalkan($w, 'bayar',
            fn ($w) => $this->bayar($p->id, $w, $porsi, $metode));

        switch ($tipe) {
            case 'tukang':
            case 'umum':
                $r <= 70
                    ? $bayar($t->copy()->addDays(mt_rand(3, (int) max(4, $p->jatuh_tempo->diffInDays($t, true))))->setTime(mt_rand(8, 16), mt_rand(0, 59)), null, $this->acakDari(['tunai', 'transfer']))
                    : $bayar($jt->copy()->addDays(mt_rand(5, 40)), null, 'tunai');
                break;
            case 'grosir':
                $r <= 80 ? $bayar($jt->copy()->subDays(mt_rand(0, 4))) : $bayar($jt->copy()->addDays(mt_rand(5, 30)));
                break;
            default: // proyek
                if ($r <= 50) {
                    $bayar($jt->copy()->subDays(mt_rand(0, 5)));
                } elseif ($r <= 75) {
                    $this->jadwalkan($jt->copy()->subDays(mt_rand(0, 3)), 'bayar', fn ($w) => $this->beriGiro($p->id, $w));
                } elseif ($r <= 85) {
                    $bayar($jt->copy()->subDays(mt_rand(0, 3)), 0.5);
                    $bayar($jt->copy()->addDays(mt_rand(7, 20)));
                } else {
                    $bayar($jt->copy()->addDays(mt_rand(10, 60)));
                }
        }
    }

    private function bayar(int $penjualanId, Carbon $w, ?float $porsi, string $metode): void
    {
        $p = Penjualan::find($penjualanId);
        $menunggu = (float) $p->giro()->where('status', 'menunggu')->sum('nominal');
        $sisa = $p->sisa - $menunggu;
        if ($p->is_batal || $sisa <= 0) {
            return;
        }
        $jumlah = $porsi ? round($sisa * $porsi, -3) : $sisa;
        $ket = $metode === 'transfer' ? 'Transfer '.$this->acakDari(DataDemo::BANK) : 'Bayar tunai di toko';
        PenjualanService::bayar($p, ['jumlah' => min($jumlah, $sisa), 'metode' => $metode, 'tanggal' => $w,
            'keterangan' => $porsi ? 'Cicilan · '.$ket : 'Pelunasan · '.$ket], $p->pelanggan_id ? $this->pemilik : $this->kasir);
    }

    private function beriGiro(int $penjualanId, Carbon $w): void
    {
        $p = Penjualan::find($penjualanId);
        if ($p->is_batal || $p->sisa <= 0) {
            return;
        }
        $jtGiro = $w->copy()->addDays(mt_rand(7, 21))->setTime(10, 0);
        $giro = PenjualanService::bayar($p, [
            'jumlah' => $p->sisa, 'metode' => 'giro', 'tanggal' => $w,
            'giro_nomor' => $this->acakDari(['CG', 'BG', 'GR']).' '.mt_rand(100000, 999999),
            'giro_bank' => $this->acakDari(DataDemo::BANK),
            'giro_jatuh_tempo' => $jtGiro->toDateString(),
        ], $this->pemilik);

        $this->jadwalkan($jtGiro, 'bayar', function ($t) use ($giro, $penjualanId) {
            $giro->refresh();
            if ($giro->status !== 'menunggu') {
                return;
            }
            $ke = ++$this->giroJatuh;
            if (mt_rand(1, 100) <= 90 && $ke !== 2) {
                PenjualanService::cairkanGiro($giro, $this->pemilik, $t);
            } else {
                $giro->update(['status' => 'ditolak', 'tanggal_proses' => $t->toDateString()]);
                $this->jadwalkan($t->copy()->addDays(mt_rand(5, 15)), 'bayar', fn ($w) => $this->bayar($penjualanId, $w, null, 'transfer'));
            }
        });
    }

    // ------------------------------------------------------------------ keranjang belanja

    /** @return array<int, array{kode: string, satuan: string, qty: float}> */
    private function keranjang(string $paket, bool $proyek = false): array
    {
        $baris = DataDemo::PAKET[$paket];
        $hasil = [];

        if ($paket === 'kecil') {
            $bobot = [];
            foreach ($baris as $i => $r) {
                $bobot[$i] = $r[4] * 10;
            }
            $dipilih = [];
            for ($n = mt_rand(1, 3); $n > 0; $n--) {
                $dipilih[$this->bobot($bobot)] = true;
            }
            $baris = array_intersect_key($baris, $dipilih);
        } else {
            $baris = array_filter($baris, fn ($r) => mt_rand(1, 1000) <= $r[4] * 1000);
        }

        foreach ($baris as [$kodeAlt, $satuanAlt, $min, $max, , $langkah]) {
            $kode = $this->acakDari(explode('|', $kodeAlt));
            $alt = explode('|', $satuanAlt);
            $idx = count($alt) > 1 && mt_rand(1, 100) <= 30 ? mt_rand(1, count($alt) - 1) : 0;
            $satuan = isset($this->satuan[$kode][$alt[$idx]]) ? $alt[$idx] : array_key_first($this->satuan[$kode]);

            if ($idx === 0) {
                $q = $min + (mt_rand(0, 1000) / 1000) * ($max - $min);
                $q = max($langkah, round($q / $langkah) * $langkah);
            } else {
                $q = mt_rand(1, $this->satuan[$kode][$satuan]->isi >= 10 ? 2 : 4);
            }

            if ($proyek) {
                [$satuan, $q] = $this->skalaProyek($kode, $satuan, $q);
            }
            $hasil[] = ['kode' => $kode, 'satuan' => $satuan, 'qty' => $q];
        }

        return $this->gabung($hasil);
    }

    private function skalaProyek(string $kode, string $satuan, float $q): array
    {
        $ada = $this->satuan[$kode];
        foreach (['truk' => [1, 2], 'kubik' => [1, 4], 'seribu' => [1, 4], 'roll' => [1, 3]] as $s => [$a, $b]) {
            if (isset($ada[$s])) {
                return [$s, mt_rand($a, $b)];
            }
        }
        if ($ada[$satuan]->harga_umum >= 500000) {
            return [$satuan, $q];
        }

        return [$satuan, max(1, round($q * mt_rand(2, 5)))];
    }

    private function gabung(array $keranjang): array
    {
        $hasil = [];
        foreach ($keranjang as $r) {
            $k = $r['kode'].'|'.$r['satuan'];
            isset($hasil[$k]) ? $hasil[$k]['qty'] += $r['qty'] : $hasil[$k] = $r;
        }

        return array_values($hasil);
    }

    private function perluKirim(array $keranjang): bool
    {
        foreach ($keranjang as $r) {
            $pref = substr($r['kode'], 0, 3);
            if ($pref === 'PSR' || $pref === 'BTA' || in_array($r['satuan'], ['palet', 'truk', 'seribu', 'kubik'])
                || ($pref === 'SMN' && $r['qty'] >= 6)
                || (in_array($pref, ['BSI', 'KYU', 'ATP']) && $r['qty'] >= 8)) {
                return true;
            }
        }

        return false;
    }

    /** Kurangi qty bila stok fisik tidak cukup (untuk barang yang diambil langsung). */
    private function sesuaikanStok(array $keranjang): array
    {
        $hasil = [];
        foreach ($keranjang as $r) {
            $s = $this->satuan[$r['kode']][$r['satuan']];
            $stok = $this->barang[$r['kode']]->fresh()->stok;
            $maks = floor($stok / $s->isi);
            if ($maks >= 1) {
                $hasil[] = ['qty' => min($r['qty'], $maks)] + $r;
            }
        }

        return $hasil;
    }

    private function baris(array $keranjang, string $kategori, bool $nego): array
    {
        return array_map(function ($r) use ($kategori, $nego) {
            $s = $this->satuan[$r['kode']][$r['satuan']];
            $harga = $s->fresh()->harga($kategori);
            if ($nego && $harga >= 20000 && mt_rand(1, 100) <= 40) {
                $bulat = $harga >= 100000 ? 500 : 100;
                $harga = max(ceil($this->barang[$r['kode']]->harga_pokok * $s->isi * 1.01 / $bulat) * $bulat,
                    round($harga * (1 - mt_rand(5, 30) / 1000) / $bulat) * $bulat);
            }

            return ['barang_satuan_id' => $s->id, 'qty' => $r['qty'], 'harga' => $harga];
        }, $keranjang);
    }

    private function estimasi(array $keranjang, string $kategori): float
    {
        return array_sum(array_map(fn ($r) => $r['qty'] * $this->satuan[$r['kode']][$r['satuan']]->harga($kategori), $keranjang));
    }

    private function estimasiData(array $data): float
    {
        return array_sum(array_map(fn ($r) => $r['qty'] * $r['harga'], $data['items']));
    }

    // ------------------------------------------------------------------ gudang & pembelian

    private function restock(Carbon $t, int $sisaHari): void
    {
        $order = [];
        foreach ($this->barang as $kode => $b) {
            if ($sisaHari <= 12 && in_array($kode, self::SENGAJA_MENIPIS)) {
                continue;
            }
            [$hpp, $normal, $min, $supplierKey] = $this->info[$kode];
            $b->refresh();
            $tersedia = $b->stok - $b->dipesan_qty;
            if ($tersedia > $min * 1.5) {
                continue;
            }
            $butuh = $normal * 1.3 - $tersedia;
            $beli = collect($this->satuan[$kode])
                ->filter(fn ($s) => $s->isi > 1 && floor($s->isi) == $s->isi)
                ->sortByDesc('isi')->first() ?? collect($this->satuan[$kode])->firstWhere('isi', 1.0);
            if (! $beli) {
                continue;
            }
            if (str_starts_with($kode, 'SMN')) {
                $beli = $this->satuan[$kode]['sak'];
            }
            $faktor = str_starts_with($kode, 'BSI') ? $this->faktorBesi : 1;
            $order[$supplierKey][] = [
                'barang_satuan_id' => $beli->id,
                'qty' => max(1, ceil($butuh / $beli->isi)),
                'harga' => round($hpp * $beli->isi * $faktor * (1 + mt_rand(-10, 10) / 1000) / 50) * 50,
            ];
        }

        foreach ($order as $key => $items) {
            $sup = $this->supplier[$key];
            $sub = array_sum(array_map(fn ($r) => $r['qty'] * $r['harga'], $items));
            $pembelian = PembelianService::simpan([
                'supplier_id' => $sup->id,
                'no_faktur' => 'INV/'.strtoupper(substr(preg_replace('/^(CV|PT|UD) /', '', $sup->nama), 0, 3)).'/'.$t->format('ym').'/'.mt_rand(1000, 9999),
                'tanggal' => $t,
                'items' => $items,
                'diskon' => in_array($key, ['semen', 'cat']) ? round($sub * 0.01, -2) : 0,
                'ongkos_angkut' => ['besi' => 150000, 'keramik' => 100000, 'kayu' => 75000][$key] ?? 0,
                'bayar' => $sup->tempo_hari ? 'tempo' : 'lunas',
                'metode' => 'tunai',
            ], $this->gudang);

            if ($pembelian->sisa > 0) {
                $w = $key === 'kayu'
                    ? $pembelian->jatuh_tempo->copy()->addDays(mt_rand(3, 20))
                    : $pembelian->jatuh_tempo->copy()->subDays(mt_rand(0, 3));
                $this->jadwalkan($w->setTime(14, mt_rand(0, 59)), 'bayar', function ($w) use ($pembelian) {
                    $pembelian->refresh();
                    if ($pembelian->sisa > 0) {
                        PembelianService::bayar($pembelian, ['jumlah' => $pembelian->sisa, 'metode' => 'transfer', 'tanggal' => $w,
                            'keterangan' => 'Transfer '.$this->acakDari(DataDemo::BANK)], $this->pemilik);
                    }
                });
            }
        }
    }

    private function hargaBesiNaik(): void
    {
        $this->faktorBesi = 1.04;
        foreach (['BSI-001', 'BSI-002', 'BSI-003', 'BSI-004', 'BSI-005', 'BSI-006'] as $kode) {
            foreach ($this->satuan[$kode] as $s) {
                foreach (['harga_umum', 'harga_tukang', 'harga_proyek', 'harga_grosir'] as $kolom) {
                    $s->{$kolom} = round($s->{$kolom} * 1.04 / 500) * 500;
                }
                $s->save();
            }
        }
    }

    private function opname(Carbon $t): void
    {
        $koreksi = [
            'SMN-002' => [-2, '2 sak mengeras, atap gudang bocor'],
            'PKU-001' => [-0.4, 'Susut timbangan eceran'],
            'PSR-001' => [-0.5, 'Susut terbawa hujan'],
            'BTA-001' => [-35, 'Pecah saat bongkar muat'],
            'LST-003' => [3, 'Sisa potongan roll lama belum tercatat'],
        ];
        foreach ($koreksi as $kode => [$qty, $ket]) {
            $b = $this->barang[$kode]->fresh();
            if ($b->stok + $qty >= 0) {
                StokService::mutasi($b, $qty, 'penyesuaian', 'OPNAME', $ket, $t, $this->pemilik->id);
            }
        }
    }

    // ------------------------------------------------------------------ penutup

    private function rapikan(): void
    {
        // Komisi tukang dibayar Sabtu sore pada minggu berikutnya (yang belum sampai jadwalnya = belum dibayar).
        Penjualan::query()->aktif()->whereNotNull('tukang_id')->get()
            ->each(function (Penjualan $p) {
                $sabtu = $p->tanggal->copy()->addDays(7)->next('Saturday')->setTime(16, 0);
                if ($sabtu->lte($this->sekarang)) {
                    $p->update(['komisi_dibayar_at' => $sabtu]);
                }
            });

        // Barang yang sengaja tidak di-restock: pastikan tampil sebagai stok menipis.
        foreach (self::SENGAJA_MENIPIS as $kode) {
            $b = $this->barang[$kode]->fresh();
            if ($b->stok > $b->stok_minimum) {
                $b->update(['stok_minimum' => ceil($b->stok * 1.2)]);
            }
        }
    }

    // ------------------------------------------------------------------ util acak

    private function bobot(array $bobot): string|int
    {
        $total = array_sum($bobot);
        $r = mt_rand(1, (int) $total);
        foreach ($bobot as $k => $w) {
            $r -= $w;
            if ($r <= 0) {
                return $k;
            }
        }

        return array_key_first($bobot);
    }

    private function acakDari(array $daftar): mixed
    {
        return $daftar[array_rand($daftar)];
    }
}
