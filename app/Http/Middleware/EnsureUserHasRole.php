<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Memastikan peran pengguna sesuai dengan daftar peran yang diizinkan pada rute.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Akses ditolak. Fitur ini hanya tersedia untuk Pemilik Toko.',
                ], 403);
            }

            abort(403, 'Akses ditolak. Fitur ini hanya tersedia untuk Pemilik Toko.');
        }

        return $next($request);
    }
}
