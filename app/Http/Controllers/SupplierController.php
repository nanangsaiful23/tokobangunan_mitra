<?php

namespace App\Http\Controllers;

use App\Models\Pembelian;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        return view('supplier.index', [
            'judul' => 'Supplier',
            'data' => Supplier::query()
                ->addSelect(['hutang' => Pembelian::selectRaw('coalesce(sum(total - dibayar),0)')->whereColumn('supplier_id', 'supplier.id')])
                ->addSelect(['beli90' => Pembelian::selectRaw('coalesce(sum(total),0)')->whereColumn('supplier_id', 'supplier.id')->where('tanggal', '>=', today()->subDays(90))])
                ->addSelect(['terakhir' => Pembelian::selectRaw('max(tanggal)')->whereColumn('supplier_id', 'supplier.id')])
                ->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Supplier::create($this->validasi($request));

        return back()->with('sukses', 'Supplier ditambahkan.');
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($this->validasi($request));

        return back()->with('sukses', 'Supplier diperbarui.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => 'required|max:150', 'kontak' => 'nullable|max:80', 'telepon' => 'nullable|max:30',
            'alamat' => 'nullable|max:255', 'produk' => 'nullable|max:255', 'tempo_hari' => 'nullable|integer|min:0|max:180',
        ]) + ['tempo_hari' => 0];
    }
}
