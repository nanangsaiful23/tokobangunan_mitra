<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function form()
    {
        return view('auth.masuk', ['akun' => User::orderByRaw("field(peran, 'pemilik', 'kasir', 'gudang')")->get()]);
    }

    public function masuk(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if (! Auth::attempt($data, true)) {
            return back()->withInput()->with('gagal', 'Email atau kata sandi salah.');
        }
        $request->session()->regenerate();

        return redirect()->intended(route($request->user()->peran === 'kasir' ? 'kasir' : 'beranda'));
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
