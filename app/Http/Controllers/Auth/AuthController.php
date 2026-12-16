<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Mengarahkan pengunjung atau pengguna masuk ke beranda sesuai peran.
     */
    public function home(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->isActive()) {
            $this->terminateSession($request);

            return redirect()->route('login')->withErrors([
                'email' => 'Email atau kata sandi salah, atau akun staf Anda sedang dinonaktifkan oleh Pemilik Toko.',
            ]);
        }

        return redirect()->route($user->isPemilik() ? 'pemilik.dasbor' : 'stok.index');
    }

    /**
     * Menampilkan halaman masuk Okcek (FR-01).
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Memverifikasi email, kata sandi, dan status is_active pengguna.
     *
     * @throws ValidationException
     */
    public function login(LoginRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $credentials = [
            'email' => mb_strtolower(trim((string) $validated['email'])),
            'password' => (string) $validated['password'],
            'is_active' => true,
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => ['Email atau kata sandi salah, atau akun staf Anda sedang dinonaktifkan oleh Pemilik Toko.'],
            ]);
        }

        $request->session()->regenerate();

        $user = $request->user();
        $targetUrl = route($user->isPemilik() ? 'pemilik.dasbor' : 'stok.index');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Berhasil masuk ke Okcek.',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'nama' => $user->nama,
                        'email' => $user->email,
                        'role' => $user->role,
                    ],
                    'redirect_to' => $targetUrl,
                ],
            ]);
        }

        return redirect()->intended($targetUrl);
    }

    /**
     * Mengeluarkan sesi pengguna saat ini dan memperbarui token CSRF.
     */
    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        $this->terminateSession($request);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Anda berhasil keluar dari Okcek.',
            ]);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Anda berhasil keluar dari Okcek.');
    }

    /**
     * Menghapus sesi autentikasi serta meregenerasi token CSRF dengan aman.
     */
    private function terminateSession(Request $request): void
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }
}
