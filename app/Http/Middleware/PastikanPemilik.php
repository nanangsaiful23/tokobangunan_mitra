<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PastikanPemilik
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isPemilik()) {
            return redirect()->route('beranda')->with('gagal', 'Menu ini khusus untuk pemilik toko.');
        }

        return $next($request);
    }
}
