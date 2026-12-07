<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Http\Request;

class PengaturanController extends Controller
{
    public function edit()
    {
        return view('pengaturan.edit', [
            'judul' => 'Pengaturan',
            'p' => Pengaturan::aktif(),
            'kendaraan' => Kendaraan::all(),
            'pengguna' => User::orderBy('id')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'nama_toko' => 'required|max:100', 'alamat' => 'nullable|max:255', 'kota' => 'nullable|max:100',
            'telepon' => 'nullable|max:40', 'rekening' => 'nullable|max:150', 'catatan_nota' => 'nullable|max:500',
            'persen_komisi' => 'required|numeric|min:0|max:20', 'batas_nego_persen' => 'required|numeric|min:0|max:50',
        ]);
        $p = Pengaturan::first() ?? new Pengaturan;
        $p->fill($data)->save();

        return back()->with('sukses', 'Pengaturan disimpan.');
    }

    public function kendaraan(Request $request)
    {
        Kendaraan::create($request->validate([
            'nama' => 'required|max:60', 'nopol' => 'required|max:20', 'kapasitas' => 'nullable|max:60', 'sopir' => 'nullable|max:60',
        ]));

        return back()->with('sukses', 'Kendaraan ditambahkan.');
    }
}
