<?php

namespace Database\Seeders;

/**
 * Data contoh toko bangunan (Sleman, Yogyakarta) dengan merek & harga pasaran akhir 2026.
 * Semua nama toko, orang, alamat, dan nomor telepon adalah fiktif.
 */
class DataDemo
{
    public const TOKO = [
        'nama_toko' => 'TB Mitra Bangun',
        'alamat' => 'Jl. Raya Tajem No. 17, Maguwoharjo, Depok',
        'kota' => 'Sleman, D.I. Yogyakarta',
        'telepon' => '0812-3456-7890',
        'rekening' => 'BCA 846-123-4567 a.n. TB Mitra Bangun',
        'catatan_nota' => 'Barang yang sudah dibeli tidak dapat ditukar/dikembalikan kecuali ada perjanjian. Mohon periksa barang saat diterima.',
        'persen_komisi' => 2,
        'batas_nego_persen' => 5,
    ];

    public const PENGGUNA = [
        ['Hendra Wijaya', 'pemilik@demo.test', 'pemilik'],
        ['Rina Lestari', 'kasir@demo.test', 'kasir'],
        ['Bayu Saputra', 'gudang@demo.test', 'gudang'],
    ];

    public const KENDARAAN = [
        ['Pick Up L300', 'AB 8123 KL', '±1,5 m³ / 1 ton', 'Pak Marno'],
        ['Pick Up Gran Max', 'AB 8456 TR', '±1,5 m³ / 1 ton', 'Mas Heru'],
        ['Truk Engkel Colt Diesel', 'AB 8812 GH', '±5 m³ / 4 ton', 'Pak Tarjo'],
    ];

    /** kategori => [kode supplier pemasok] */
    public const KATEGORI = [
        'Semen & Mortar' => 'semen',
        'Pasir, Batu & Bata' => 'pasir',
        'Besi & Baja' => 'besi',
        'Kayu & Triplek' => 'kayu',
        'Atap & Plafon' => 'besi',
        'Keramik & Granit' => 'keramik',
        'Cat & Pelapis' => 'cat',
        'Pipa & Sanitasi' => 'pipa',
        'Listrik' => 'listrik',
        'Paku, Kawat & Baut' => 'besi',
        'Perkakas' => 'pipa',
    ];

    public const SUPPLIER = [
        'semen' => ['CV Sinar Semen Abadi', 'Pak Rudi', '0813-2877-4410', 'Jl. Magelang Km 9, Sleman', 'Semen Gresik, Tiga Roda, Dynamix, Mortar Utama', 30],
        'pasir' => ['UD Pasir Merapi Sejahtera', 'Pak Wagiman', '0857-2911-3086', 'Cangkringan, Sleman', 'Pasir Merapi, Pasir Progo, batu split, bata', 0],
        'besi' => ['PT Baja Mulia Distribusi', 'Bu Lina', '0811-2650-7731', 'Jl. Ring Road Barat No. 41, Gamping', 'Besi beton, baja ringan, hollow, paku, kawat', 30],
        'kayu' => ['CV Kayu Lestari Jaya', 'Pak Darto', '0822-4310-6652', 'Jl. Wates Km 6, Gamping', 'Triplek, multipleks, kaso, papan', 21],
        'keramik' => ['CV Keramik Indah Sentosa', 'Mas Andre', '0812-2709-1184', 'Jl. Solo Km 9, Kalasan', 'Roman, Platinum, Asia Tile, Mulia, Indogress', 30],
        'cat' => ['CV Mitra Cat Sentosa', 'Bu Diana', '0878-3925-1047', 'Jl. Kaliurang Km 6, Depok', 'Avian, Dulux, Nippon Paint, No Drop', 30],
        'pipa' => ['CV Pipa Prima Distribusi', 'Pak Yanto', '0856-4120-9935', 'Jl. Imogiri Timur Km 5, Bantul', 'Rucika, Wavin, Onda, perkakas', 30],
        'listrik' => ['PT Elektrika Jaya Utama', 'Mas Fajar', '0821-3378-2269', 'Jl. Gejayan No. 102, Depok', 'Eterna, Supreme, Broco, Schneider, Philips', 30],
    ];

    /**
     * [kode, nama, merek, satuan dasar, HPP per satuan dasar, stok normal, stok minimum, lokasi,
     *  [[satuan, isi, harga eceran], ...] (yang pertama = satuan utama di kasir), keterangan]
     */
    public const BARANG = [
        'Semen & Mortar' => [
            ['SMN-001', 'Semen Gresik PCC 40 kg', 'Semen Gresik', 'sak', 57500, 340, 100, 'Gudang A', [['sak', 1, 62000], ['palet', 40, 2440000]], null],
            ['SMN-002', 'Semen Tiga Roda PCC 40 kg', 'Tiga Roda', 'sak', 58500, 260, 80, 'Gudang A', [['sak', 1, 63000], ['palet', 40, 2480000]], null],
            ['SMN-003', 'Semen Dynamix Serbaguna 40 kg', 'Dynamix', 'sak', 55500, 180, 60, 'Gudang A', [['sak', 1, 60000]], null],
            ['SMN-004', 'Semen Padang PCC 50 kg', 'Semen Padang', 'sak', 68500, 60, 30, 'Gudang A', [['sak', 1, 74000]], null],
            ['SMN-005', 'Semen Putih Tiga Roda 40 kg', 'Tiga Roda', 'sak', 106000, 24, 8, 'Gudang A', [['sak', 1, 118000]], 'Untuk nat dan acian halus'],
            ['SMN-006', 'Mortar Perekat Bata Ringan 40 kg', 'Mortar Utama', 'sak', 84000, 70, 25, 'Gudang A', [['sak', 1, 95000]], null],
            ['SMN-007', 'Mortar Plester Instan 40 kg', 'Mortar Utama', 'sak', 86000, 45, 20, 'Gudang A', [['sak', 1, 98000]], null],
            ['SMN-008', 'Mortar Acian Putih 40 kg', 'Mortar Utama', 'sak', 92000, 30, 10, 'Gudang A', [['sak', 1, 105000]], null],
        ],
        'Pasir, Batu & Bata' => [
            ['PSR-001', 'Pasir Merapi (Pasir Cor)', null, 'm³', 265000, 38, 12, 'Halaman', [['pick up', 1.5, 480000], ['m³', 1, 330000], ['truk', 5, 1500000]], '1 pick up ±1,5 m³ · 1 truk ±5 m³'],
            ['PSR-002', 'Pasir Progo (Pasir Pasang)', null, 'm³', 235000, 30, 10, 'Halaman', [['pick up', 1.5, 435000], ['m³', 1, 300000], ['truk', 5, 1375000]], '1 pick up ±1,5 m³ · 1 truk ±5 m³'],
            ['PSR-003', 'Batu Split 1/2', null, 'm³', 290000, 18, 6, 'Halaman', [['m³', 1, 360000], ['pick up', 1.5, 520000], ['truk', 5, 1700000]], 'Untuk campuran cor'],
            ['PSR-004', 'Batu Kali Belah', null, 'm³', 195000, 16, 6, 'Halaman', [['m³', 1, 250000], ['truk', 5, 1150000]], 'Untuk pondasi'],
            ['PSR-005', 'Sirtu Urug', null, 'm³', 140000, 20, 6, 'Halaman', [['m³', 1, 180000], ['truk', 5, 820000]], 'Pasir batu untuk urug lantai'],
            ['BTA-001', 'Bata Merah Press', null, 'biji', 750, 18000, 5000, 'Halaman', [['biji', 1, 950], ['seribu', 1000, 880000]], null],
            ['BTA-002', 'Bata Ringan Hebel 60x20x7,5 cm', 'Grand Elephant', 'biji', 5450, 1665, 555, 'Halaman', [['biji', 1, 7000], ['kubik', 111, 690000]], '1 kubik (m³) = 111 biji'],
            ['BTA-003', 'Bata Ringan Hebel 60x20x10 cm', 'Grand Elephant', 'biji', 7300, 996, 332, 'Halaman', [['biji', 1, 9000], ['kubik', 83, 710000]], '1 kubik (m³) = 83 biji'],
            ['BTA-004', 'Batako Press 10x20x40 cm', null, 'biji', 2300, 2400, 600, 'Halaman', [['biji', 1, 3000]], null],
            ['BTA-005', 'Paving Block Bata 6 cm Abu-abu', null, 'biji', 1550, 3960, 880, 'Halaman', [['biji', 1, 2000], ['m²', 44, 82000]], '1 m² = 44 biji'],
        ],
        'Besi & Baja' => [
            ['BSI-001', 'Besi Beton 8 mm Full SNI (12 m)', null, 'batang', 49500, 420, 120, 'Gudang B', [['batang', 1, 54000]], 'Berat ±4,7 kg per batang'],
            ['BSI-002', 'Besi Beton 8 mm Banci (12 m)', null, 'batang', 34500, 180, 60, 'Gudang B', [['batang', 1, 38000]], 'Non-SNI, diameter riil ±7,2 mm'],
            ['BSI-003', 'Besi Beton 10 mm Full SNI (12 m)', null, 'batang', 77000, 300, 80, 'Gudang B', [['batang', 1, 84000]], 'Berat ±7,4 kg per batang'],
            ['BSI-004', 'Besi Beton 12 mm Full SNI (12 m)', null, 'batang', 111500, 160, 50, 'Gudang B', [['batang', 1, 121000]], 'Berat ±10,7 kg per batang'],
            ['BSI-005', 'Besi Ulir 13 mm SNI (12 m)', null, 'batang', 131000, 90, 30, 'Gudang B', [['batang', 1, 142000]], null],
            ['BSI-006', 'Besi Beton 6 mm (12 m)', null, 'batang', 26500, 350, 100, 'Gudang B', [['batang', 1, 30000]], 'Untuk begel / sengkang'],
            ['BSI-007', 'Wiremesh M8 (2,1 x 5,4 m)', null, 'lembar', 430000, 16, 10, 'Gudang B', [['lembar', 1, 480000]], null],
            ['BSI-008', 'Baja Ringan Kanal C75 0,75 mm (6 m)', 'Taso', 'batang', 86000, 260, 80, 'Gudang B', [['batang', 1, 98000]], null],
            ['BSI-009', 'Reng Baja Ringan R32 0,45 mm (6 m)', 'Taso', 'batang', 39000, 420, 120, 'Gudang B', [['batang', 1, 46000]], null],
            ['BSI-010', 'Hollow Galvalum 4x4 cm 0,3 mm (4 m)', null, 'batang', 25000, 300, 80, 'Gudang B', [['batang', 1, 30000]], null],
            ['BSI-011', 'Hollow Galvalum 2x4 cm 0,3 mm (4 m)', null, 'batang', 18000, 380, 100, 'Gudang B', [['batang', 1, 22000]], null],
            ['BSI-012', 'Besi Siku 40x40x4 mm (6 m)', null, 'batang', 148000, 40, 12, 'Gudang B', [['batang', 1, 165000]], null],
        ],
        'Kayu & Triplek' => [
            ['KYU-001', 'Triplek 3 mm (122x244 cm)', null, 'lembar', 44000, 120, 40, 'Gudang B', [['lembar', 1, 52000]], null],
            ['KYU-002', 'Triplek 9 mm (122x244 cm)', null, 'lembar', 102000, 80, 25, 'Gudang B', [['lembar', 1, 118000]], null],
            ['KYU-003', 'Multipleks 12 mm (122x244 cm)', null, 'lembar', 145000, 50, 15, 'Gudang B', [['lembar', 1, 165000]], null],
            ['KYU-004', 'Multipleks Meranti 18 mm (122x244 cm)', null, 'lembar', 255000, 30, 10, 'Gudang B', [['lembar', 1, 285000]], null],
            ['KYU-005', 'Kayu Kaso Meranti 5x7 cm (4 m)', null, 'batang', 52000, 150, 40, 'Gudang B', [['batang', 1, 62000]], null],
            ['KYU-006', 'Papan Cor Sengon 2x20 cm (4 m)', null, 'lembar', 31000, 200, 60, 'Gudang B', [['lembar', 1, 38000]], null],
            ['KYU-007', 'Bambu Steger (6 m)', null, 'batang', 17000, 300, 80, 'Halaman', [['batang', 1, 22000]], 'Untuk penyangga cor'],
        ],
        'Atap & Plafon' => [
            ['ATP-001', 'Gypsum Board 9 mm (120x240 cm)', 'Jayaboard', 'lembar', 68000, 140, 40, 'Gudang C', [['lembar', 1, 78000]], null],
            ['ATP-002', 'GRC Board 4 mm (122x244 cm)', null, 'lembar', 53000, 90, 25, 'Gudang C', [['lembar', 1, 62000]], null],
            ['ATP-003', 'Spandek Pasir 0,30 mm', null, 'meter', 44000, 260, 80, 'Gudang C', [['meter', 1, 52000]], 'Dipotong sesuai panjang pesanan'],
            ['ATP-004', 'Genteng Metal Pasir (80x100 cm)', null, 'lembar', 26500, 300, 80, 'Gudang C', [['lembar', 1, 32000]], null],
            ['ATP-005', 'Genteng Keramik Natural', 'Kanmuri', 'biji', 8000, 1800, 500, 'Gudang C', [['biji', 1, 9500]], null],
            ['ATP-006', 'Seng Gelombang BJLS 0,20 (180 cm)', null, 'lembar', 41000, 120, 40, 'Gudang C', [['lembar', 1, 48000]], null],
        ],
        'Keramik & Granit' => [
            ['KRM-001', 'Keramik Lantai 40x40 Putih Polos', 'Roman', 'keping', 18500, 600, 180, 'Gudang C', [['dus', 6, 128000], ['keping', 1, 22500]], '1 dus = 6 keping = 0,96 m²'],
            ['KRM-002', 'Keramik Lantai 40x40 Motif Kayu', 'Platinum', 'keping', 10500, 720, 180, 'Gudang C', [['dus', 6, 72000], ['keping', 1, 12500]], '1 dus = 6 keping = 0,96 m²'],
            ['KRM-003', 'Keramik Kamar Mandi 30x30 Kasar', 'Asia Tile', 'keping', 5300, 880, 220, 'Gudang C', [['dus', 11, 66000], ['keping', 1, 6500]], '1 dus = 11 keping = 0,99 m²'],
            ['KRM-004', 'Keramik Dinding 25x40 Putih', 'Mulia', 'keping', 6900, 800, 200, 'Gudang C', [['dus', 10, 78000], ['keping', 1, 8500]], '1 dus = 10 keping = 1 m²'],
            ['KRM-005', 'Granit 60x60 Cream Polished', 'Indogress', 'keping', 54000, 120, 80, 'Gudang C', [['dus', 4, 245000], ['keping', 1, 63000]], '1 dus = 4 keping = 1,44 m²'],
            ['KRM-006', 'Nat Keramik Abu-abu 1 kg', null, 'bungkus', 10500, 120, 30, 'Rak 2', [['bungkus', 1, 14000]], null],
        ],
        'Cat & Pelapis' => [
            ['CAT-001', 'Cat Tembok Avitex 5 kg Putih', 'Avian', 'kaleng', 109000, 60, 15, 'Rak 1', [['kaleng', 1, 128000]], null],
            ['CAT-002', 'Cat Tembok Catylac 5 kg Putih', 'Dulux', 'kaleng', 100000, 72, 15, 'Rak 1', [['kaleng', 1, 118000]], null],
            ['CAT-003', 'Cat Tembok Vinilex 5 kg Putih', 'Nippon Paint', 'kaleng', 121000, 40, 10, 'Rak 1', [['kaleng', 1, 142000]], null],
            ['CAT-004', 'Cat Eksterior Weathershield 2,5 L Putih', 'Dulux', 'kaleng', 360000, 12, 6, 'Rak 1', [['kaleng', 1, 415000]], null],
            ['CAT-005', 'Cat Tembok Catylac Pail 25 kg Putih', 'Dulux', 'pail', 445000, 16, 5, 'Rak 1', [['pail', 1, 515000]], null],
            ['CAT-006', 'Cat Kayu & Besi 1 kg Hitam', 'Avian', 'kaleng', 70000, 36, 10, 'Rak 1', [['kaleng', 1, 82000]], null],
            ['CAT-007', 'No Drop Pelapis Anti Bocor 4 kg Abu-abu', 'No Drop', 'kaleng', 141000, 30, 8, 'Rak 1', [['kaleng', 1, 165000]], null],
            ['CAT-008', 'Pelapis Anti Bocor 4 kg Putih', 'Aquaproof', 'kaleng', 152000, 20, 6, 'Rak 1', [['kaleng', 1, 178000]], null],
            ['CAT-009', 'Thinner A Super', null, 'liter', 21000, 140, 40, 'Rak 1', [['liter', 1, 28000], ['jerigen', 20, 500000]], 'Eceran per liter atau jerigen 20 L'],
            ['CAT-010', 'Plamir Tembok 1 kg', 'Sanlex', 'kaleng', 25000, 40, 10, 'Rak 1', [['kaleng', 1, 32000]], null],
        ],
        'Pipa & Sanitasi' => [
            ['PPA-001', 'Pipa PVC 1/2" AW (4 m)', 'Rucika', 'batang', 32000, 150, 40, 'Gudang B', [['batang', 1, 38000]], null],
            ['PPA-002', 'Pipa PVC 3/4" AW (4 m)', 'Rucika', 'batang', 41000, 120, 30, 'Gudang B', [['batang', 1, 48000]], null],
            ['PPA-003', 'Pipa PVC 1" AW (4 m)', 'Rucika', 'batang', 55000, 80, 20, 'Gudang B', [['batang', 1, 64000]], null],
            ['PPA-004', 'Pipa PVC 3" D (4 m)', 'Wavin', 'batang', 102000, 60, 15, 'Gudang B', [['batang', 1, 118000]], 'Untuk saluran pembuangan'],
            ['PPA-005', 'Pipa PVC 4" D (4 m)', 'Wavin', 'batang', 146000, 40, 10, 'Gudang B', [['batang', 1, 168000]], 'Untuk saluran pembuangan'],
            ['PPA-006', 'Knee PVC 1/2" AW', 'Rucika', 'biji', 2100, 400, 100, 'Rak 3', [['biji', 1, 3000], ['pak', 50, 135000]], '1 pak = 50 biji'],
            ['PPA-007', 'Tee PVC 1/2" AW', 'Rucika', 'biji', 2400, 300, 80, 'Rak 3', [['biji', 1, 3500], ['pak', 50, 160000]], '1 pak = 50 biji'],
            ['PPA-008', 'Lem Pipa PVC 100 g', null, 'kaleng', 11500, 90, 24, 'Rak 3', [['kaleng', 1, 15000]], null],
            ['PPA-009', 'Kran Air Tembok 1/2"', 'Onda', 'biji', 33000, 48, 12, 'Rak 3', [['biji', 1, 42000]], null],
            ['PPA-010', 'Kloset Jongkok Putih', 'INA', 'biji', 195000, 12, 4, 'Gudang C', [['biji', 1, 235000]], null],
            ['PPA-011', 'Kloset Duduk Close Coupled Putih', 'TOTO', 'set', 2600000, 4, 2, 'Gudang C', [['set', 1, 2950000]], null],
            ['PPA-012', 'Floor Drain Stainless 3"', null, 'biji', 26000, 40, 10, 'Rak 3', [['biji', 1, 35000]], null],
            ['PPA-013', 'Seal Tape (Isolasi Pipa)', null, 'biji', 1800, 300, 60, 'Rak 3', [['biji', 1, 3000], ['pak', 10, 27000]], '1 pak = 10 biji'],
        ],
        'Listrik' => [
            ['LST-001', 'Kabel NYM 2x1,5 mm', 'Eterna', 'meter', 8200, 450, 150, 'Rak 4', [['meter', 1, 9500], ['roll', 50, 445000]], '1 roll = 50 meter'],
            ['LST-002', 'Kabel NYM 2x2,5 mm', 'Eterna', 'meter', 12600, 260, 120, 'Rak 4', [['meter', 1, 14500], ['roll', 50, 685000]], '1 roll = 50 meter'],
            ['LST-003', 'Kabel NYA 1,5 mm Merah', 'Supreme', 'meter', 3700, 800, 200, 'Rak 4', [['meter', 1, 4500], ['roll', 100, 410000]], '1 roll = 100 meter'],
            ['LST-004', 'Kabel NYM 3x2,5 mm', 'Supreme', 'meter', 18200, 200, 50, 'Rak 4', [['meter', 1, 21000], ['roll', 50, 995000]], '1 roll = 50 meter'],
            ['LST-005', 'Saklar Tunggal Inbow', 'Broco', 'biji', 14500, 90, 24, 'Rak 4', [['biji', 1, 19000]], null],
            ['LST-006', 'Stop Kontak Inbow', 'Broco', 'biji', 16000, 90, 24, 'Rak 4', [['biji', 1, 21000]], null],
            ['LST-007', 'MCB 1 Phase 10A', 'Schneider', 'biji', 56000, 30, 10, 'Rak 4', [['biji', 1, 68000]], null],
            ['LST-008', 'Lampu LED 12 W Putih', 'Philips', 'biji', 43000, 60, 20, 'Rak 4', [['biji', 1, 52000], ['dus', 12, 600000]], '1 dus = 12 biji'],
            ['LST-009', 'Fitting Plafon', 'Broco', 'biji', 6500, 100, 30, 'Rak 4', [['biji', 1, 9000]], null],
            ['LST-010', 'Pipa Conduit Listrik 20 mm (2,9 m)', 'Clipsal', 'batang', 7000, 150, 40, 'Rak 4', [['batang', 1, 9500]], null],
        ],
        'Paku, Kawat & Baut' => [
            ['PKU-001', 'Paku Kayu 5 cm (2")', null, 'kg', 15500, 75, 20, 'Rak 2', [['kg', 1, 19000], ['ons', 0.1, 2000], ['dus', 25, 450000]], '1 dus = 25 kg'],
            ['PKU-002', 'Paku Kayu 7 cm (3")', null, 'kg', 15500, 90, 20, 'Rak 2', [['kg', 1, 19000], ['ons', 0.1, 2000], ['dus', 25, 450000]], '1 dus = 25 kg'],
            ['PKU-003', 'Paku Kayu 10 cm (4")', null, 'kg', 15000, 60, 15, 'Rak 2', [['kg', 1, 18500], ['ons', 0.1, 2000], ['dus', 25, 440000]], '1 dus = 25 kg'],
            ['PKU-004', 'Paku Beton 5 cm', null, 'kg', 31000, 18, 5, 'Rak 2', [['kg', 1, 38000], ['ons', 0.1, 4000]], null],
            ['PKU-005', 'Paku Payung Seng', null, 'kg', 24000, 20, 5, 'Rak 2', [['kg', 1, 30000], ['ons', 0.1, 3500]], null],
            ['PKU-006', 'Kawat Bendrat', null, 'kg', 18500, 110, 25, 'Rak 2', [['kg', 1, 22000], ['roll', 25, 500000]], '1 roll = 25 kg'],
            ['PKU-007', 'Baut Roofing Baja Ringan 12x20', null, 'biji', 200, 4000, 1000, 'Rak 2', [['pak', 100, 25000], ['biji', 1, 300]], '1 pak = 100 biji'],
            ['PKU-008', 'Sekrup Gypsum 6x1"', null, 'biji', 60, 6000, 1500, 'Rak 2', [['pak', 100, 8500], ['biji', 1, 100]], '1 pak = 100 biji'],
        ],
        'Perkakas' => [
            ['PKS-001', 'Meteran 5 m', 'Stanley', 'biji', 58000, 24, 6, 'Rak 5', [['biji', 1, 78000]], null],
            ['PKS-002', 'Kuas Cat 3"', 'Eterna', 'biji', 9500, 96, 24, 'Rak 5', [['biji', 1, 14000], ['lusin', 12, 150000]], null],
            ['PKS-003', 'Roll Cat 9" + Gagang', null, 'set', 27000, 36, 10, 'Rak 5', [['set', 1, 38000]], null],
            ['PKS-004', 'Sekop Pasir Gagang Kayu', null, 'biji', 55000, 20, 6, 'Rak 5', [['biji', 1, 72000]], null],
            ['PKS-005', 'Cetok Semen 7"', null, 'biji', 15000, 40, 10, 'Rak 5', [['biji', 1, 22000]], null],
            ['PKS-006', 'Ember Cor Hitam', null, 'biji', 8500, 120, 24, 'Rak 5', [['biji', 1, 12000], ['lusin', 12, 130000]], null],
            ['PKS-007', 'Gerobak Sorong', 'Artco', 'unit', 410000, 8, 3, 'Halaman', [['unit', 1, 485000]], null],
            ['PKS-008', 'Mesin Gerinda Tangan GWS 060', 'Bosch', 'unit', 470000, 6, 2, 'Rak 5', [['unit', 1, 545000]], null],
            ['PKS-009', 'Batu Potong 4"', 'Nippon Resibon', 'biji', 5800, 200, 50, 'Rak 5', [['biji', 1, 8000], ['pak', 25, 185000]], '1 pak = 25 biji'],
            ['PKS-010', 'Amplas Kertas No. 120', null, 'lembar', 2300, 200, 50, 'Rak 5', [['lembar', 1, 3500]], null],
        ],
    ];

    /** [nama, kategori, telepon, alamat, limit kredit, tempo hari, catatan, [proyek...]] */
    public const PELANGGAN = [
        ['CV Tunas Karya Konstruksi', 'proyek', '0812-2733-5180', 'Jl. Affandi No. 45, Depok, Sleman', 90000000, 30, 'Kontak: Pak Suryo (site manager)', [
            ['Ruko 3 Lantai Jl. Magelang', 'Jl. Magelang Km 7,5, Mlati, Sleman'],
            ['Gudang Logistik Berbah', 'Jl. Berbah–Prambanan Km 2, Berbah, Sleman'],
        ]],
        ['CV Griya Sembada Developer', 'proyek', '0811-2964-0377', 'Jl. Raya Tajem No. 88, Maguwoharjo', 150000000, 45, 'Perumahan 24 unit, pembayaran tiap termin', [
            ['Perumahan Griya Sembada Residence', 'Dusun Kenayan, Wedomartani, Ngemplak, Sleman'],
        ]],
        ['PT Cipta Bangun Lestari', 'proyek', '0274-488-2190', 'Jl. Laksda Adisucipto Km 8, Depok', 75000000, 30, null, [
            ['Renovasi Kantor Cabang Kalasan', 'Jl. Solo Km 13, Kalasan, Sleman'],
        ]],
        ['Panitia Pembangunan Masjid Al-Ikhlas', 'proyek', '0857-4021-6633', 'Dusun Sambiroto, Purwomartani, Kalasan', 25000000, 30, 'Bendahara: Pak Haji Mukhlis', [
            ['Masjid Al-Ikhlas Tahap 2', 'Dusun Sambiroto RT 03/RW 12, Purwomartani, Kalasan'],
        ]],
        ['Bpk. Bambang Haryanto', 'proyek', '0813-9200-4815', 'Perum Condong Asri Blok C-7, Condongcatur', 20000000, 30, 'Renovasi rumah 2 lantai', [
            ['Renovasi Rumah Condongcatur', 'Perum Condong Asri Blok C-7, Condongcatur, Depok'],
        ]],
        ['Ibu Ratna Dewi', 'proyek', '0878-3412-0956', 'Jl. Seturan Raya No. 12, Caturtunggal', 30000000, 30, 'Bangun kos 12 kamar', [
            ['Kos 12 Kamar Seturan', 'Gg. Mawar No. 5, Seturan, Caturtunggal, Depok'],
        ]],
        ['TB Sido Makmur', 'grosir', '0812-2611-7742', 'Jl. Prambanan–Piyungan Km 3, Prambanan', 40000000, 30, 'Toko pengecer, ambil tiap minggu', []],
        ['UD Sumber Barokah', 'grosir', '0856-2903-1178', 'Jl. Kaliurang Km 17, Pakem, Sleman', 30000000, 30, null, []],
        ['Toko Material Rejeki Lancar', 'grosir', '0822-2650-4431', 'Jl. Wonosari Km 10, Piyungan, Bantul', 25000000, 21, null, []],
        ['Pak Sugeng (Tukang Batu)', 'tukang', '0813-2840-1170', 'Dusun Karangmojo, Purwomartani', 3000000, 14, null, []],
        ['Pak Wahyudi (Mandor)', 'tukang', '0857-2722-9310', 'Jl. Tajem Gg. Sawo No. 4, Maguwoharjo', 7500000, 14, 'Sering bawa pelanggan renovasi', []],
        ['Mas Anton (Tukang Listrik)', 'tukang', '0812-1590-6634', 'Perum Pondok Permai Blok A-3, Kalasan', 3000000, 14, null, []],
        ['Pak Darmaji (Tukang Kayu)', 'tukang', '0819-0388-2251', 'Dusun Krajan, Wedomartani, Ngemplak', 3000000, 14, null, []],
        ['Mas Yoga (Tukang Cat)', 'tukang', '0896-7341-2208', 'Jl. Kenari Gg. 3 No. 7, Sinduadi', 2000000, 14, null, []],
        ['Pak Paijo (Tukang Batu)', 'tukang', '0852-2915-4407', 'Dusun Bayen, Purwomartani, Kalasan', 2500000, 14, null, []],
        ['Pak Gunawan (Tukang Las & Baja Ringan)', 'tukang', '0813-9277-0153', 'Jl. Raya Berbah No. 21, Berbah', 5000000, 14, null, []],
        ['Bu Sri Wahyuni', 'umum', '0812-2766-3109', 'Perum Taman Asri Blok C-12, Maguwoharjo', 0, 0, null, []],
        ['Pak Hartono', 'umum', '0856-4300-7781', 'Jl. Kaliurang Km 8, Ngaglik', 0, 0, null, []],
        ['Mas Dimas Pratama', 'umum', '0821-3540-9926', 'Jl. Palagan Tentara Pelajar Km 10, Ngaglik', 0, 0, null, []],
        ['Bu Endang Sulistyowati', 'umum', '0813-2879-4400', 'Perum Griya Kencana Blok B-4, Kalasan', 0, 0, null, []],
        ['Pak Teguh Santoso', 'umum', '0878-3990-1265', 'Dusun Sambiroto RT 05, Purwomartani', 0, 0, null, []],
        ['Mbak Novi Andriani', 'umum', '0857-2010-3347', 'Jl. Godean Km 5, Godean', 0, 0, null, []],
        ['Pak Suparman', 'umum', '0819-0477-6612', 'Jl. Wonosari Km 7, Banguntapan', 0, 0, null, []],
        ['Bu Yuli Astuti', 'umum', '0812-1544-7038', 'Perum Bumi Sembada Blok F-7, Berbah', 0, 0, null, []],
        ['Pak Haryadi', 'umum', '0852-2770-9154', 'Jl. Raya Tajem No. 54, Maguwoharjo', 0, 0, null, []],
        ['Mas Rizky Fadillah', 'umum', '0896-2311-0487', 'Jl. Ring Road Utara No. 88, Condongcatur', 0, 0, null, []],
        ['Bu Wulan Sari', 'umum', '0813-9017-2265', 'Dusun Kenayan RT 02, Wedomartani', 0, 0, null, []],
        ['Pak Slamet Riyanto', 'umum', '0822-2980-5513', 'Jl. Solo Km 11, Kalasan', 2000000, 7, 'Langganan, boleh bon seminggu', []],
    ];

    /**
     * Paket belanja yang umum terjadi. Tiap baris: [kode (alternatif dipisah |), satuan (alternatif |), min, maks, peluang, kelipatan]
     */
    public const PAKET = [
        'cor' => [
            ['SMN-001|SMN-002|SMN-003', 'sak', 4, 20, 1.0, 1],
            ['PSR-001', 'pick up|m³', 1, 2, 0.8, 1],
            ['PSR-003', 'm³|pick up', 1, 2, 0.6, 0.5],
            ['BSI-001|BSI-003|BSI-002', 'batang', 6, 30, 0.8, 1],
            ['BSI-006', 'batang', 5, 25, 0.6, 1],
            ['PKU-006', 'kg', 1, 4, 0.7, 0.5],
            ['KYU-006', 'lembar', 4, 12, 0.4, 1],
            ['KYU-007', 'batang', 6, 20, 0.4, 1],
            ['BSI-007', 'lembar', 1, 4, 0.15, 1],
        ],
        'tembok' => [
            ['BTA-001', 'biji|seribu', 300, 1500, 0.5, 50],
            ['BTA-002|BTA-003', 'biji|kubik', 50, 300, 0.45, 10],
            ['SMN-006', 'sak', 2, 8, 0.35, 1],
            ['SMN-001|SMN-002|SMN-003|SMN-004', 'sak', 3, 15, 0.9, 1],
            ['PSR-002', 'pick up|m³', 1, 2, 0.8, 1],
            ['SMN-007|SMN-008', 'sak', 1, 5, 0.25, 1],
            ['PSR-004', 'm³', 1, 3, 0.15, 1],
            ['BTA-004', 'biji', 100, 500, 0.15, 50],
            ['PKS-005', 'biji', 1, 2, 0.2, 1],
            ['PKS-006', 'biji', 2, 6, 0.3, 1],
        ],
        'atap' => [
            ['BSI-008', 'batang', 8, 40, 1.0, 1],
            ['BSI-009', 'batang', 10, 50, 0.9, 1],
            ['PKU-007', 'pak', 1, 5, 0.9, 1],
            ['ATP-004|ATP-003|ATP-006', 'lembar|meter', 10, 60, 0.7, 1],
            ['ATP-005', 'biji', 200, 800, 0.15, 50],
            ['PKS-009', 'biji', 2, 10, 0.4, 1],
            ['BSI-012', 'batang', 2, 8, 0.2, 1],
        ],
        'plafon' => [
            ['ATP-001|ATP-002', 'lembar', 4, 24, 1.0, 1],
            ['BSI-010', 'batang', 6, 30, 0.8, 1],
            ['BSI-011', 'batang', 8, 40, 0.8, 1],
            ['PKU-008', 'pak', 1, 4, 0.8, 1],
            ['PKU-001', 'kg|ons', 1, 3, 0.3, 0.5],
        ],
        'keramik' => [
            ['KRM-001|KRM-002|KRM-003|KRM-004|KRM-005', 'dus', 4, 30, 1.0, 1],
            ['SMN-001|SMN-002|SMN-003', 'sak', 2, 8, 0.7, 1],
            ['KRM-006', 'bungkus', 1, 5, 0.8, 1],
            ['SMN-005', 'sak', 1, 1, 0.2, 1],
            ['PSR-002', 'pick up', 1, 1, 0.3, 1],
        ],
        'cat' => [
            ['CAT-001|CAT-002|CAT-003|CAT-005|CAT-004', 'kaleng|pail', 1, 4, 1.0, 1],
            ['CAT-010', 'kaleng', 1, 3, 0.4, 1],
            ['PKS-002', 'biji', 1, 3, 0.6, 1],
            ['PKS-003', 'set', 1, 2, 0.6, 1],
            ['PKS-010', 'lembar', 2, 10, 0.4, 1],
            ['CAT-009', 'liter', 1, 3, 0.3, 1],
            ['CAT-007|CAT-008', 'kaleng', 1, 2, 0.25, 1],
            ['CAT-006', 'kaleng', 1, 2, 0.15, 1],
        ],
        'listrik' => [
            ['LST-001|LST-002|LST-004', 'meter|roll', 5, 30, 1.0, 1],
            ['LST-003', 'meter', 10, 50, 0.4, 5],
            ['LST-005', 'biji', 1, 6, 0.7, 1],
            ['LST-006', 'biji', 1, 6, 0.7, 1],
            ['LST-009', 'biji', 1, 6, 0.5, 1],
            ['LST-008', 'biji', 1, 6, 0.5, 1],
            ['LST-007', 'biji', 1, 2, 0.3, 1],
            ['LST-010', 'batang', 2, 10, 0.4, 1],
        ],
        'pipa' => [
            ['PPA-001|PPA-002|PPA-003', 'batang', 2, 10, 1.0, 1],
            ['PPA-004|PPA-005', 'batang', 1, 4, 0.5, 1],
            ['PPA-006', 'biji|pak', 2, 12, 0.8, 1],
            ['PPA-007', 'biji', 1, 6, 0.6, 1],
            ['PPA-008', 'kaleng', 1, 2, 0.7, 1],
            ['PPA-013', 'biji', 1, 5, 0.6, 1],
            ['PPA-009', 'biji', 1, 3, 0.4, 1],
            ['PPA-012', 'biji', 1, 2, 0.3, 1],
            ['PPA-010|PPA-011', 'biji|set', 1, 1, 0.15, 1],
        ],
        'kayu' => [
            ['KYU-001|KYU-002|KYU-003|KYU-004', 'lembar', 1, 10, 1.0, 1],
            ['KYU-005', 'batang', 2, 12, 0.6, 1],
            ['PKU-001|PKU-002|PKU-003', 'kg', 1, 3, 0.8, 0.5],
            ['PKS-010', 'lembar', 2, 6, 0.3, 1],
        ],
        // Belanja kecil di kasir: diambil 1–3 baris secara acak.
        'kecil' => [
            ['PKU-001|PKU-002|PKU-003|PKU-004|PKU-005', 'ons|kg', 2, 8, 3, 1],
            ['PPA-013', 'biji', 1, 3, 2, 1],
            ['PPA-008', 'kaleng', 1, 1, 1.5, 1],
            ['PKS-010', 'lembar', 1, 5, 1.5, 1],
            ['PKS-009', 'biji', 1, 5, 1.5, 1],
            ['PKS-005', 'biji', 1, 1, 1, 1],
            ['PKS-006', 'biji', 1, 3, 1, 1],
            ['LST-005|LST-006|LST-009', 'biji', 1, 3, 2, 1],
            ['CAT-009', 'liter', 1, 2, 1, 1],
            ['SMN-001|SMN-002|SMN-003', 'sak', 1, 3, 3, 1],
            ['PKS-001', 'biji', 1, 1, 0.8, 1],
            ['KRM-006', 'bungkus', 1, 2, 1, 1],
            ['PKU-006', 'ons|kg', 3, 10, 1, 1],
            ['PPA-006|PPA-007', 'biji', 1, 4, 1.5, 1],
            ['LST-001|LST-003', 'meter', 2, 10, 1.5, 1],
            ['CAT-006', 'kaleng', 1, 1, 0.8, 1],
            ['PKS-002', 'biji', 1, 2, 1, 1],
            ['PKS-004', 'biji', 1, 1, 0.5, 1],
            ['PPA-009', 'biji', 1, 1, 0.8, 1],
            ['LST-008', 'biji', 1, 2, 1, 1],
            ['PKS-007', 'unit', 1, 1, 0.15, 1],
            ['PKS-008', 'unit', 1, 1, 0.15, 1],
        ],
        // Toko pengecer kulakan.
        'grosir' => [
            ['SMN-001|SMN-002', 'sak|palet', 20, 60, 0.9, 5],
            ['PKU-001|PKU-002|PKU-003', 'dus', 1, 2, 0.6, 1],
            ['PKU-006', 'roll', 1, 2, 0.5, 1],
            ['CAT-001|CAT-002', 'kaleng', 6, 12, 0.6, 2],
            ['LST-001|LST-003', 'roll', 1, 3, 0.5, 1],
            ['PPA-001|PPA-002', 'batang', 10, 30, 0.5, 5],
            ['PPA-006', 'pak', 1, 2, 0.4, 1],
            ['PPA-013', 'pak', 2, 5, 0.4, 1],
            ['KRM-002|KRM-003', 'dus', 10, 30, 0.35, 5],
            ['PKS-006|PKS-002', 'lusin', 1, 2, 0.4, 1],
            ['PKS-009', 'pak', 1, 2, 0.3, 1],
        ],
    ];

    /** Bobot paket per jenis pelanggan. */
    public const POLA = [
        'walkin' => ['kecil' => 46, 'cat' => 12, 'pipa' => 12, 'listrik' => 10, 'tembok' => 8, 'keramik' => 4, 'kayu' => 5, 'plafon' => 3],
        'umum' => ['tembok' => 20, 'cor' => 12, 'keramik' => 15, 'cat' => 15, 'atap' => 10, 'plafon' => 8, 'pipa' => 10, 'listrik' => 10],
        'tukang' => ['tembok' => 18, 'cor' => 15, 'cat' => 12, 'listrik' => 12, 'pipa' => 12, 'atap' => 10, 'plafon' => 8, 'keramik' => 8, 'kayu' => 5],
        'proyek' => ['cor' => 30, 'tembok' => 25, 'atap' => 15, 'keramik' => 10, 'plafon' => 10, 'pipa' => 5, 'listrik' => 5],
        'grosir' => ['grosir' => 100],
    ];

    public const PENERIMA = ['Pak Suryo', 'Mandor Darsono', 'Pak Haji Mukhlis', 'Mas Bowo', 'Bu Ratna', 'Pak Bambang', 'Satpam proyek',
        'Pak Kardi', 'Mas Wawan', 'Bu Sri', 'Ybs', 'Pak Tukiman'];

    public const BANK = ['BCA', 'Mandiri', 'BRI', 'BNI', 'BPD DIY'];
}
