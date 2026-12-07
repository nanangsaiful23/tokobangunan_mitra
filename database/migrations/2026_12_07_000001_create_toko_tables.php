<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Seluruh tabel inti toko bangunan.
 | Aturan umum:
 | - Stok selalu disimpan dalam SATUAN DASAR barang (sak, batang, meter, kg, m³, keping ...).
 | - Satuan jual lain (roll, dus, ons, pick up ...) punya "isi" = berapa satuan dasar (boleh desimal).
 | - Harga ada 4 lapis sesuai kategori pelanggan: umum, tukang, proyek, grosir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan', function (Blueprint $t) {
            $t->id();
            $t->string('nama_toko');
            $t->string('alamat')->nullable();
            $t->string('kota')->nullable();
            $t->string('telepon')->nullable();
            $t->string('rekening')->nullable();
            $t->text('catatan_nota')->nullable();
            $t->decimal('persen_komisi', 5, 2)->default(2);
            $t->decimal('batas_nego_persen', 5, 2)->default(5);
            $t->timestamps();
        });

        Schema::create('kategori_barang', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->unsignedSmallInteger('urutan')->default(0);
            $t->timestamps();
        });

        Schema::create('barang', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->unique();
            $t->string('nama');
            $t->foreignId('kategori_barang_id')->constrained('kategori_barang');
            $t->string('merek')->nullable();
            $t->string('satuan_dasar', 20);
            $t->decimal('stok', 14, 3)->default(0);
            $t->decimal('stok_minimum', 14, 3)->default(0);
            $t->decimal('harga_pokok', 15, 2)->default(0); // per satuan dasar (rata-rata)
            $t->string('lokasi')->nullable();
            $t->string('keterangan')->nullable();
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        Schema::create('barang_satuan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $t->string('nama', 30);
            $t->decimal('isi', 14, 4)->default(1);
            $t->decimal('harga_umum', 15, 2)->default(0);
            $t->decimal('harga_tukang', 15, 2)->default(0);
            $t->decimal('harga_proyek', 15, 2)->default(0);
            $t->decimal('harga_grosir', 15, 2)->default(0);
            $t->boolean('utama')->default(false);
            $t->timestamps();
        });

        Schema::create('pelanggan', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->unique();
            $t->string('nama');
            $t->string('kategori', 10)->default('umum');
            $t->string('telepon')->nullable();
            $t->string('alamat')->nullable();
            $t->decimal('limit_kredit', 15, 2)->default(0);
            $t->unsignedSmallInteger('tempo_hari')->default(0);
            $t->string('catatan')->nullable();
            $t->timestamps();
        });

        Schema::create('proyek', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pelanggan_id')->constrained('pelanggan')->cascadeOnDelete();
            $t->string('nama');
            $t->string('alamat')->nullable();
            $t->string('status', 10)->default('berjalan');
            $t->timestamps();
        });

        Schema::create('supplier', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('kontak')->nullable();
            $t->string('telepon')->nullable();
            $t->string('alamat')->nullable();
            $t->string('produk')->nullable();
            $t->unsignedSmallInteger('tempo_hari')->default(30);
            $t->timestamps();
        });

        Schema::create('kendaraan', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('nopol', 20);
            $t->string('kapasitas')->nullable();
            $t->string('sopir')->nullable();
            $t->timestamps();
        });

        Schema::create('penjualan', function (Blueprint $t) {
            $t->id();
            $t->string('nomor', 30)->unique();
            $t->string('jenis', 10)->default('penjualan'); // penawaran | penjualan
            $t->string('nomor_penawaran', 30)->nullable();
            $t->dateTime('tanggal');
            $t->foreignId('pelanggan_id')->nullable()->constrained('pelanggan');
            $t->foreignId('proyek_id')->nullable()->constrained('proyek');
            $t->string('kategori_harga', 10)->default('umum');
            $t->foreignId('tukang_id')->nullable()->constrained('pelanggan');
            $t->decimal('persen_komisi', 5, 2)->default(0);
            $t->decimal('komisi', 15, 2)->default(0);
            $t->dateTime('komisi_dibayar_at')->nullable();
            $t->decimal('subtotal', 15, 2)->default(0);
            $t->decimal('diskon', 15, 2)->default(0);
            $t->decimal('ongkir', 15, 2)->default(0);
            $t->decimal('total', 15, 2)->default(0);
            $t->decimal('dibayar', 15, 2)->default(0);
            $t->date('jatuh_tempo')->nullable();
            $t->date('berlaku_sampai')->nullable();
            $t->string('cara_ambil', 10)->default('ambil'); // ambil | kirim | titip
            $t->string('alamat_kirim')->nullable();
            $t->text('catatan')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->dateTime('batal_at')->nullable();
            $t->string('alasan_batal')->nullable();
            $t->timestamps();
            $t->index(['jenis', 'tanggal']);
        });

        Schema::create('penjualan_item', function (Blueprint $t) {
            $t->id();
            $t->foreignId('penjualan_id')->constrained('penjualan')->cascadeOnDelete();
            $t->foreignId('barang_id')->constrained('barang');
            $t->foreignId('barang_satuan_id')->nullable()->constrained('barang_satuan')->nullOnDelete();
            $t->string('satuan', 30);
            $t->decimal('isi', 14, 4)->default(1);
            $t->decimal('qty', 14, 3);
            $t->decimal('harga', 15, 2);
            $t->decimal('harga_normal', 15, 2);
            $t->decimal('subtotal', 15, 2);
            $t->decimal('hpp', 15, 2)->default(0); // per satuan jual, saat transaksi
            $t->decimal('qty_keluar', 14, 3)->default(0);
            $t->timestamps();
        });

        Schema::create('giro', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pelanggan_id')->nullable()->constrained('pelanggan');
            $t->foreignId('penjualan_id')->constrained('penjualan')->cascadeOnDelete();
            $t->string('nomor', 40);
            $t->string('bank', 40);
            $t->decimal('nominal', 15, 2);
            $t->date('tanggal_terima');
            $t->date('jatuh_tempo');
            $t->string('status', 10)->default('menunggu'); // menunggu | cair | ditolak
            $t->date('tanggal_proses')->nullable();
            $t->timestamps();
        });

        Schema::create('pembayaran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('penjualan_id')->constrained('penjualan')->cascadeOnDelete();
            $t->dateTime('tanggal');
            $t->decimal('jumlah', 15, 2);
            $t->string('metode', 10); // tunai | transfer | qris | giro
            $t->foreignId('giro_id')->nullable()->constrained('giro')->nullOnDelete();
            $t->string('keterangan')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->timestamps();
        });

        Schema::create('pengiriman', function (Blueprint $t) {
            $t->id();
            $t->string('nomor', 30)->unique();
            $t->foreignId('penjualan_id')->constrained('penjualan')->cascadeOnDelete();
            $t->string('jenis', 10)->default('kirim'); // kirim | ambil
            $t->dateTime('tanggal');
            $t->foreignId('kendaraan_id')->nullable()->constrained('kendaraan')->nullOnDelete();
            $t->string('sopir')->nullable();
            $t->string('alamat')->nullable();
            $t->string('status', 12)->default('dijadwalkan'); // dijadwalkan | dikirim | diterima
            $t->string('penerima')->nullable();
            $t->dateTime('diterima_at')->nullable();
            $t->string('catatan')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->timestamps();
        });

        Schema::create('pengiriman_item', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pengiriman_id')->constrained('pengiriman')->cascadeOnDelete();
            $t->foreignId('penjualan_item_id')->constrained('penjualan_item')->cascadeOnDelete();
            $t->decimal('qty', 14, 3);
            $t->timestamps();
        });

        Schema::create('pembelian', function (Blueprint $t) {
            $t->id();
            $t->string('nomor', 30)->unique();
            $t->foreignId('supplier_id')->constrained('supplier');
            $t->string('no_faktur')->nullable();
            $t->date('tanggal');
            $t->decimal('subtotal', 15, 2)->default(0);
            $t->decimal('diskon', 15, 2)->default(0);
            $t->decimal('ongkos_angkut', 15, 2)->default(0);
            $t->decimal('total', 15, 2)->default(0);
            $t->decimal('dibayar', 15, 2)->default(0);
            $t->date('jatuh_tempo')->nullable();
            $t->string('catatan')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->timestamps();
        });

        Schema::create('pembelian_item', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pembelian_id')->constrained('pembelian')->cascadeOnDelete();
            $t->foreignId('barang_id')->constrained('barang');
            $t->foreignId('barang_satuan_id')->nullable()->constrained('barang_satuan')->nullOnDelete();
            $t->string('satuan', 30);
            $t->decimal('isi', 14, 4)->default(1);
            $t->decimal('qty', 14, 3);
            $t->decimal('harga', 15, 2);
            $t->decimal('subtotal', 15, 2);
            $t->timestamps();
        });

        Schema::create('pembayaran_hutang', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pembelian_id')->constrained('pembelian')->cascadeOnDelete();
            $t->date('tanggal');
            $t->decimal('jumlah', 15, 2);
            $t->string('metode', 10);
            $t->string('keterangan')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->timestamps();
        });

        Schema::create('mutasi_stok', function (Blueprint $t) {
            $t->id();
            $t->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $t->dateTime('tanggal');
            $t->string('jenis', 12); // saldo_awal | masuk | keluar | penyesuaian
            $t->decimal('qty', 14, 3); // + masuk, - keluar (satuan dasar)
            $t->decimal('stok_akhir', 14, 3);
            $t->string('referensi', 40)->nullable();
            $t->string('keterangan')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->timestamps();
            $t->index(['barang_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        foreach (['mutasi_stok', 'pembayaran_hutang', 'pembelian_item', 'pembelian', 'pengiriman_item', 'pengiriman',
            'pembayaran', 'giro', 'penjualan_item', 'penjualan', 'kendaraan', 'supplier', 'proyek', 'pelanggan',
            'barang_satuan', 'barang', 'kategori_barang', 'pengaturan'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
