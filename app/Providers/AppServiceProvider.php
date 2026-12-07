<?php

namespace App\Providers;

use App\Models\Barang;
use App\Models\Pengaturan;
use App\Models\Pengiriman;
use App\Models\Penjualan;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('*', function ($view) {
            static $toko = null;
            $toko ??= Pengaturan::aktif();
            $view->with('toko', $toko);
        });

        View::composer('layouts.app', function ($view) {
            if (! auth()->check()) {
                return;
            }
            $view->with('lencana', [
                'pengiriman' => Pengiriman::where('jenis', 'kirim')->whereIn('status', ['dijadwalkan', 'dikirim'])->count(),
                'piutang' => Penjualan::belumLunas()->where('jatuh_tempo', '<', today())->count(),
                'stok' => Barang::where('aktif', true)->whereColumn('stok', '<=', 'stok_minimum')->count(),
                'penawaran' => Penjualan::where('jenis', 'penawaran')->whereNull('batal_at')
                    ->where('berlaku_sampai', '>=', today())->count(),
            ]);
        });
    }
}
