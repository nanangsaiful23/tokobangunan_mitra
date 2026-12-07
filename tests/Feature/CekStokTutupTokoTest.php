<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Daftar & teks WA cek stok fast moving saat tutup toko di beranda. */
class CekStokTutupTokoTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function kasir(): User
    {
        return User::where('peran', 'kasir')->first();
    }

    public function test_teks_wa_hanya_memuat_barang_bertanda_fast_moving_dengan_stok_sistem(): void
    {
        [$ditandai, $lain] = Barang::where('aktif', true)->orderBy('id')->limit(2)->get();
        $ditandai->update(['cek_harian' => true, 'stok' => 37]);
        $nonaktif = Barang::where('aktif', true)->whereKeyNot([$ditandai->id, $lain->id])->first();
        $nonaktif->update(['cek_harian' => true, 'aktif' => false]);

        $teks = $this->actingAs($this->kasir())->get('/')->assertOk()->viewData('teksCekTutup');

        $this->assertStringContainsString('*CEK STOK TUTUP TOKO*', $teks);
        $this->assertStringContainsString('Kasir: '.$this->kasir()->name, $teks);
        $this->assertStringContainsString('1. *'.$ditandai->nama.'*', $teks);
        $this->assertStringContainsString('Sistem: 37 '.$ditandai->satuan_dasar, $teks);
        $this->assertStringContainsString('Real: ....... '.$ditandai->satuan_dasar, $teks);
        $this->assertStringNotContainsString($lain->nama, $teks);
        $this->assertStringNotContainsString($nonaktif->nama, $teks);
    }

    public function test_tanpa_barang_bertanda_daftar_diisi_barang_paling_sering_terjual(): void
    {
        $res = $this->actingAs($this->kasir())->get('/')->assertOk()
            ->assertSee('otomatis: 10 barang paling sering terjual');

        $daftar = $res->viewData('cekTutup');
        $this->assertTrue($res->viewData('cekTutupOtomatis'));
        $this->assertNotEmpty($daftar);
        $this->assertLessThanOrEqual(10, $daftar->count());
    }

    public function test_centang_fast_moving_di_form_barang_tersimpan_dan_bisa_dilepas(): void
    {
        $b = Barang::with('satuan')->first();
        $data = $b->only(['kode', 'nama', 'kategori_barang_id', 'satuan_dasar']) + [
            'aktif' => 1,
            'satuan' => $b->satuan->map(fn ($s) => $s->only(['id', 'nama', 'isi', 'harga_umum', 'harga_tukang', 'harga_proyek', 'harga_grosir']))->all(),
        ];
        $pemilik = User::where('peran', 'pemilik')->first();

        $this->actingAs($pemilik)->put("/barang/{$b->id}", $data + ['cek_harian' => 1])->assertRedirect();
        $this->assertTrue($b->fresh()->cek_harian);

        $this->actingAs($pemilik)->put("/barang/{$b->id}", $data)->assertRedirect();
        $this->assertFalse($b->fresh()->cek_harian);
    }
}
