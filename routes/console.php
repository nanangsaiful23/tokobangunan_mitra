<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('demo:reset {--paksa : Lewati konfirmasi}', function () {
    if (! $this->option('paksa') && ! $this->confirm('Semua data akan dihapus dan diisi ulang dengan data contoh. Lanjutkan?')) {
        return 1;
    }
    $mulai = microtime(true);
    $this->call('migrate:fresh', ['--force' => true, '--seed' => true]);
    $this->info('Data contoh siap dalam '.round(microtime(true) - $mulai, 1).' detik. Login: pemilik@demo.test / demo123');

    return 0;
})->purpose('Kosongkan database lalu isi ulang data contoh toko bangunan');
