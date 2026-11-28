<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // 1. Kalo belum login, tendang ke halaman login
        if (!Auth::check()) {
            return redirect('/login');
        }

        $userRole = Auth::user()->role;
        $allowedRoles = $roles;

        // Role hanya mendapat akses jika disebutkan secara eksplisit pada route.

        // 2. Kalo rolenya tetep gak ada di daftar izin, tendang balik
        if (!in_array($userRole, $allowedRoles)) {
            // Arahin ke halaman yang paling netral dan kasih pesan error
            return redirect()->route('admin.pelanggan')->with('error', '🛑 Akses Ditolak! Jabatan lu gak punya izin buka halaman ini bre!');
        }

        // 3. Kalo aman, silakan masuk bos!
        return $next($request);
    }
}