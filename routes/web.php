<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PengirimanController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\PiutangController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'form'])->name('login');
    Route::post('/masuk', [AuthController::class, 'masuk']);
});
Route::post('/keluar', [AuthController::class, 'keluar'])->name('keluar');

Route::middleware('auth')->group(function () {
    Route::get('/', BerandaController::class)->name('beranda');

    Route::get('/kasir', [KasirController::class, 'index'])->name('kasir');
    Route::post('/kasir', [KasirController::class, 'simpan'])->name('kasir.simpan');

    Route::controller(PenjualanController::class)->group(function () {
        Route::get('/penjualan', 'index')->name('penjualan.index');
        Route::get('/penawaran', 'penawaran')->name('penawaran.index');
        Route::get('/penjualan/{penjualan}', 'show')->name('penjualan.show');
        Route::get('/penjualan/{penjualan}/cetak', 'cetak')->name('penjualan.cetak');
        Route::post('/penjualan/{penjualan}/bayar', 'bayar')->name('penjualan.bayar');
        Route::post('/penjualan/{penjualan}/setujui', 'setujui')->name('penjualan.setujui');
        Route::post('/penjualan/{penjualan}/batal', 'batal')->name('penjualan.batal')->middleware('pemilik');
    });

    Route::controller(PengirimanController::class)->group(function () {
        Route::get('/pengiriman', 'index')->name('pengiriman.index');
        Route::get('/penjualan/{penjualan}/keluar', 'create')->name('pengiriman.create');
        Route::post('/penjualan/{penjualan}/keluar', 'store')->name('pengiriman.store');
        Route::get('/pengiriman/{pengiriman}/cetak', 'cetak')->name('pengiriman.cetak');
        Route::post('/pengiriman/{pengiriman}/status', 'status')->name('pengiriman.status');
    });

    Route::controller(PiutangController::class)->group(function () {
        Route::get('/piutang', 'index')->name('piutang.index');
        Route::get('/giro', 'giro')->name('giro.index');
        Route::post('/giro/{giro}/cair', 'cair')->name('giro.cair');
        Route::post('/giro/{giro}/tolak', 'tolak')->name('giro.tolak');
    });

    Route::resource('pelanggan', PelangganController::class)->except('destroy')
        ->parameters(['pelanggan' => 'pelanggan']);
    Route::post('/pelanggan/{pelanggan}/proyek', [PelangganController::class, 'tambahProyek'])->name('pelanggan.proyek');

    Route::controller(BarangController::class)->group(function () {
        Route::get('/barang', 'index')->name('barang.index');
        Route::get('/barang/baru', 'create')->name('barang.create');
        Route::post('/barang', 'store')->name('barang.store');
        Route::get('/barang/{barang}', 'show')->name('barang.show');
        Route::get('/barang/{barang}/ubah', 'edit')->name('barang.edit');
        Route::put('/barang/{barang}', 'update')->name('barang.update');
        Route::post('/barang/{barang}/opname', 'opname')->name('barang.opname');
        Route::get('/harga-massal', 'hargaMassal')->name('harga.massal')->middleware('pemilik');
        Route::post('/harga-massal', 'simpanHargaMassal')->name('harga.massal.simpan')->middleware('pemilik');
    });

    Route::get('/stok', [StokController::class, 'index'])->name('stok.index');

    Route::controller(PembelianController::class)->group(function () {
        Route::get('/pembelian', 'index')->name('pembelian.index');
        Route::get('/pembelian/baru', 'create')->name('pembelian.create');
        Route::post('/pembelian', 'store')->name('pembelian.store');
        Route::get('/pembelian/{pembelian}', 'show')->name('pembelian.show');
        Route::post('/pembelian/{pembelian}/bayar', 'bayar')->name('pembelian.bayar');
    });

    Route::controller(SupplierController::class)->group(function () {
        Route::get('/supplier', 'index')->name('supplier.index');
        Route::post('/supplier', 'store')->name('supplier.store');
        Route::put('/supplier/{supplier}', 'update')->name('supplier.update');
    });

    Route::middleware('pemilik')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/barang', [LaporanController::class, 'barang'])->name('laporan.barang');
        Route::get('/laporan/komisi', [LaporanController::class, 'komisi'])->name('laporan.komisi');
        Route::post('/laporan/komisi/bayar', [LaporanController::class, 'bayarKomisi'])->name('laporan.komisi.bayar');
        Route::get('/pengaturan', [PengaturanController::class, 'edit'])->name('pengaturan');
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
        Route::post('/pengaturan/kendaraan', [PengaturanController::class, 'kendaraan'])->name('pengaturan.kendaraan');
    });
});
