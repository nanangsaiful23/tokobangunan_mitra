# Demo Sistem Toko Bangunan — "TB Mitra Bangun"

Aplikasi contoh (MVP) untuk ditunjukkan ke calon klien toko bangunan. Isinya data
simulasi ±75 hari operasional toko fiktif di Maguwoharjo, Sleman: barang bermerek
asli (Semen Gresik, Pasir Merapi, Besi Full SNI, Keramik Roman, Cat Avian, pipa
Rucika, dll.), pelanggan tukang/proyek/grosir, surat jalan, piutang, dan giro.
Tujuannya supaya klien bisa langsung menunjuk "ini perlu", "ini tidak perlu",
"ini kurang".

## Menjalankan

Butuh PHP 8.4 dan MySQL (XAMPP). Database: `toko_bangunan` (aplikasi) dan
`toko_bangunan_test` (tes), user `root` tanpa password — lihat `.env`.

```powershell
php artisan demo:reset --paksa
```

```powershell
php artisan serve --port=8010
```

Buka http://localhost:8010. Halaman login punya tombol sekali klik untuk tiap akun.

| Peran   | Email              | Password | Bisa apa |
|---------|--------------------|----------|----------|
| Pemilik | pemilik@demo.test  | demo123  | Semua menu, termasuk laporan laba, komisi, pengaturan, harga massal, batal nota; boleh tembus batas nego & limit kredit |
| Kasir   | kasir@demo.test    | demo123  | Semua menu operasional (kasir, penjualan, pengiriman, piutang, stok, pembelian); tidak bisa membuka laporan & pengaturan |
| Gudang  | gudang@demo.test   | demo123  | Saat ini sama dengan kasir |

**Jalankan `demo:reset` sebelum presentasi.** Data dibuat relatif terhadap hari
ini (nota "hari ini", jatuh tempo, pengiriman besok), dan transaksi coba-coba saat
demo sebelumnya ikut terhapus. Prosesnya ±1 menit. Panjang periode bisa diatur
dengan `DEMO_HARI` di `.env` (bawaan 75 hari).

## Yang sudah ada

**Kasir (POS)**
- Cari barang dengan nama/merek/kode, filter kategori, tombol F2 / F9.
- Satu barang banyak satuan: semen per sak/palet, pasir per pick up/m³/truk,
  kabel per meter/roll, paku per kg/ons/dus, keramik per dus/keping, paving per biji/m².
- Kalkulator keramik: masukkan luas lantai/dinding, keluar jumlah dus.
- 4 tingkat harga otomatis sesuai pelanggan: eceran, tukang, proyek, grosir.
- Harga bisa ditawar; kasir dibatasi maks. 5% di bawah harga normal dan tidak
  boleh di bawah HPP. Lebih dari itu harus pemilik.
- Bayar tunai (kembalian), transfer, QRIS, atau tempo/bon dengan DP dan cek limit kredit.
- Barang diambil sekarang, dikirim, atau dititip di toko (diambil bertahap).
- Tukang perantara dicatat dan dapat komisi.

**Penjualan & pengiriman**
- Penawaran harga (PN) → dijadikan nota penjualan (PJ) dengan satu klik.
- Surat jalan (SJ) dengan kendaraan & sopir; pengiriman proyek bisa bertahap.
- Stok baru berkurang saat barang keluar gudang, jadi "sudah dibeli belum
  diambil" terpantau terpisah dari stok bebas.
- Cetak nota A5, struk 80 mm, dan surat jalan dengan kolom tanda tangan.

**Piutang & giro**
- Umur piutang (belum jatuh tempo, 1–30, 31–60, >60 hari), per pelanggan & proyek.
- Tombol tagih lewat WhatsApp dengan pesan siap kirim.
- Giro/BG dicatat dulu, baru dihitung bayar setelah cair; giro tolak ikut tercatat.

**Stok & pembelian**
- Kartu stok per barang (setiap masuk/keluar/opname tercatat).
- Stok opname dengan selisih, daftar stok menipis, nilai stok per kategori.
- Pembelian ke supplier dengan diskon & ongkos angkut; HPP rata-rata otomatis.
- Hutang ke supplier dan pelunasannya.
- Ubah harga massal per kategori (mis. besi naik 4%).

**Laporan (pemilik)**
- Omzet, HPP, laba kotor per hari, per kategori, per jenis pelanggan, per cara bayar.
- Penjualan per barang: jumlah terjual, laba, margin, dan sisa stok.
- Komisi tukang dan pembayarannya.

## Belum ada (bahan diskusi dengan klien)

- Retur penjualan dan retur ke supplier.
- Multi gudang / multi cabang.
- Akuntansi (jurnal, neraca) dan pajak (PPN, e-Faktur).
- Kelola akun pengguna dari layar (sekarang lewat seeder), dan hak akses
  yang berbeda untuk kasir dan gudang.
- Kirim WhatsApp otomatis (sekarang membuka WhatsApp dengan pesan terisi).
- Aplikasi sopir untuk konfirmasi terima di lokasi, dengan foto.
- Barcode/label rak dan integrasi printer thermal langsung.

## Untuk pengembang

- Laravel 13, Blade, CSS/JS biasa di `public/` (tanpa build step).
- Semua perubahan stok lewat `App\Services\StokService::mutasi` (menulis kartu stok).
- Aturan penjualan di `App\Services\PenjualanService`, pembelian di `PembelianService`.
- Data contoh: `database/seeders/DataDemo.php` (master) dan `DemoSeeder.php`
  (simulasi harian memakai service yang sama dengan aplikasi).
- Tes: `php artisan test` — semua halaman terbuka tanpa error, plus aturan
  batas nego, limit kredit, kirim sebagian, penawaran → penjualan, dan giro.
