<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Memastikan pengguna yang terautentikasi masih berstatus aktif (is_active = true).
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Akun Anda sedang dinonaktifkan oleh Pemilik Toko.',
                ], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => 'Email atau kata sandi salah, atau akun staf Anda sedang dinonaktifkan oleh Pemilik Toko.',
            ]);
        }

        return $next($request);
    }
}
