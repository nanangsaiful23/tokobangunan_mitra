<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Giro;
use App\Models\Pelanggan;
use App\Models\Pembelian;
use App\Models\Pengiriman;
use App\Models\Penjualan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Semua halaman terbuka tanpa error dengan data contoh. */
class HalamanTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/')->assertRedirect('/masuk');
        $this->get('/masuk')
            ->assertOk()
            ->assertSee('Masukkan email dan kata sandi')
            ->assertDontSee('Akun demo')
            ->assertDontSee('pemilik@demo.test')
            ->assertDontSee('demo123');
    }

    public function test_semua_halaman_pemilik_terbuka(): void
    {
        $this->actingAs(User::where('peran', 'pemilik')->first());
        $p = Penjualan::aktif()->whereNotNull('pelanggan_id')->first();
        $penawaran = Penjualan::where('jenis', 'penawaran')->first();
        $urls = [
            '/', '/kasir', '/penjualan', '/penjualan?bayar=terlambat', '/penawaran', "/penjualan/{$p->id}", "/penjualan/{$p->id}/cetak",
            "/penjualan/{$p->id}/cetak?ukuran=struk", "/penjualan/{$p->id}/keluar", "/penjualan/{$p->id}/keluar?jenis=ambil",
            '/pengiriman', '/pengiriman?tab=menunggu', '/pengiriman?tab=riwayat', '/piutang', '/piutang?umur=1-30', '/giro', '/giro?status=cair',
            '/pelanggan', '/pelanggan/create', '/pelanggan/'.Pelanggan::first()->id, '/pelanggan/'.Pelanggan::first()->id.'/edit',
            '/barang', '/barang?stok=menipis', '/barang/baru', '/barang/'.Barang::first()->id, '/barang/'.Barang::first()->id.'/ubah',
            '/harga-massal', '/harga-massal?kategori=3&persen=4', '/stok', '/stok?tab=dipesan', '/stok?tab=kategori', '/stok?tab=mutasi',
            '/pembelian', '/pembelian/baru', '/pembelian/'.Pembelian::first()->id, '/supplier',
            '/laporan', '/laporan/barang', '/laporan/komisi', '/pengaturan',
        ];
        if ($penawaran) {
            $urls[] = "/penjualan/{$penawaran->id}";
            $urls[] = "/penjualan/{$penawaran->id}/cetak";
        }
        if ($k = Pengiriman::where('jenis', 'kirim')->first()) {
            $urls[] = "/pengiriman/{$k->id}/cetak";
        }
        $gagal = [];
        foreach ($urls as $url) {
            $res = $this->get($url);
            if ($res->status() !== 200) {
                $gagal[] = $url.' => '.$res->status().' '.substr((string) ($res->exception?->getMessage() ?? ''), 0, 300);
            }
        }
        $this->assertSame([], $gagal);
    }

    public function test_kasir_tidak_bisa_membuka_laporan(): void
    {
        $this->actingAs(User::where('peran', 'kasir')->first());
        $this->get('/laporan')->assertRedirect('/');
        $this->get('/kasir')->assertOk();
    }
}
