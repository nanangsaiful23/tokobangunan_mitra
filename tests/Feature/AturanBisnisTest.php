<?php

namespace Tests\Feature;

use App\Models\BarangSatuan;
use App\Models\MutasiStok;
use App\Models\Pelanggan;
use App\Models\User;
use App\Services\PenjualanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Aturan toko bangunan yang paling sering ditanyakan calon klien. */
class AturanBisnisTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function pemilik(): User
    {
        return User::where('peran', 'pemilik')->first();
    }

    private function kasir(): User
    {
        return User::where('peran', 'kasir')->first();
    }

    /** Satuan dasar (isi 1) dari barang yang stoknya longgar. */
    private function satuan(): BarangSatuan
    {
        return BarangSatuan::with('barang')->where('isi', 1)
            ->whereHas('barang', fn ($q) => $q->where('stok', '>=', 40)->where('aktif', true))
            ->first();
    }

    public function test_kasir_tidak_boleh_menawar_di_bawah_batas_nego(): void
    {
        $s = $this->satuan();
        $data = ['items' => [['barang_satuan_id' => $s->id, 'qty' => 2, 'harga' => round($s->harga_umum * 0.8)]]];

        $this->actingAs($this->kasir())->postJson('/kasir', $data)
            ->assertStatus(422)->assertJsonValidationErrors('items.0')->assertSee('batas nego');

        $this->actingAs($this->pemilik())->postJson('/kasir', $data)->assertOk();
    }

    public function test_tempo_melebihi_limit_kredit_perlu_pemilik(): void
    {
        $s = $this->satuan();
        $pelanggan = Pelanggan::where('limit_kredit', '>', 0)->first();
        $pelanggan->update(['limit_kredit' => $pelanggan->piutang_saat_ini + 1000]);
        $data = [
            'pelanggan_id' => $pelanggan->id,
            'items' => [['barang_satuan_id' => $s->id, 'qty' => 5]],
            'bayar' => ['metode' => 'tempo', 'jumlah' => 0],
        ];

        try {
            PenjualanService::simpan($data, $this->kasir());
            $this->fail('Kasir seharusnya ditolak karena melebihi limit kredit.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('limit kredit', $e->getMessage());
        }

        $this->assertSame('penjualan', PenjualanService::simpan($data, $this->pemilik())->jenis);
    }

    public function test_kirim_sebagian_mengurangi_stok_sesuai_yang_keluar(): void
    {
        $s = $this->satuan();
        $stokAwal = (float) $s->barang->stok;
        $p = PenjualanService::simpan([
            'items' => [['barang_satuan_id' => $s->id, 'qty' => 10]],
            'cara_ambil' => 'kirim',
            'alamat_kirim' => 'Jl. Kaliurang Km 9',
        ], $this->kasir());

        $this->assertEqualsWithDelta($stokAwal, $s->barang->fresh()->stok, 0.001, 'Stok belum boleh berkurang sebelum barang keluar.');
        $this->assertSame('belum', $p->fresh('items')->status_kirim);

        $item = $p->items()->first();
        PenjualanService::keluarkan($p, [$item->id => 4], ['jenis' => 'kirim'], $this->kasir());

        $barang = $s->barang->fresh();
        $this->assertEqualsWithDelta($stokAwal - 4, $barang->stok, 0.001);
        $this->assertSame('sebagian', $p->fresh('items')->status_kirim);
        $this->assertEqualsWithDelta($barang->stok, MutasiStok::where('barang_id', $barang->id)->latest('id')->value('stok_akhir'), 0.001);

        $this->expectException(ValidationException::class);
        PenjualanService::keluarkan($p, [$item->id => 7], ['jenis' => 'kirim'], $this->kasir());
    }

    public function test_penawaran_tidak_memotong_stok_dan_bisa_jadi_penjualan(): void
    {
        $s = $this->satuan();
        $stokAwal = (float) $s->barang->stok;
        $pelanggan = Pelanggan::where('kategori', 'proyek')->first();

        $pn = PenjualanService::simpan([
            'jenis' => 'penawaran',
            'pelanggan_id' => $pelanggan->id,
            'items' => [['barang_satuan_id' => $s->id, 'qty' => 3]],
        ], $this->kasir());

        $nomorPenawaran = $pn->nomor;
        $this->assertStringStartsWith('PN-', $nomorPenawaran);
        $this->assertEqualsWithDelta($stokAwal, $s->barang->fresh()->stok, 0.001);

        $pj = PenjualanService::jadikanPenjualan($pn, $this->kasir());
        $this->assertStringStartsWith('PJ-', $pj->nomor);
        $this->assertSame($nomorPenawaran, $pj->nomor_penawaran);
        $this->assertEquals($s->harga('proyek'), $pj->items()->first()->harga);
    }

    public function test_giro_baru_dihitung_lunas_setelah_cair(): void
    {
        $s = $this->satuan();
        $pelanggan = Pelanggan::where('limit_kredit', '>', 0)->first();
        $p = PenjualanService::simpan([
            'pelanggan_id' => $pelanggan->id,
            'items' => [['barang_satuan_id' => $s->id, 'qty' => 2]],
            'bayar' => ['metode' => 'tempo', 'jumlah' => 0],
        ], $this->pemilik());

        $giro = PenjualanService::bayar($p, [
            'jumlah' => $p->total, 'metode' => 'giro', 'giro_nomor' => 'BG 551203', 'giro_bank' => 'BRI',
            'giro_jatuh_tempo' => now()->addDays(14)->toDateString(),
        ], $this->kasir());

        $this->assertEquals($p->total, $p->fresh()->sisa, 'Giro yang belum cair belum mengurangi piutang.');

        PenjualanService::cairkanGiro($giro, $this->kasir());
        $this->assertSame('lunas', $p->fresh()->status_bayar);
    }
}
