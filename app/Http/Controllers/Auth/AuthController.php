<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
     * Menampilkan halaman pendaftaran akun Pemilik Toko baru.
     */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /**
     * Mendaftarkan akun Pemilik Toko baru dan langsung membuat sesi masuk aman.
     */
    public function register(RegisterRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        // Pendaftaran publik selalu menetapkan peran Pemilik Toko aktif;
        // field role maupun is_active dari payload pengguna diabaikan sepenuhnya.
        $user = User::query()->create([
            'nama' => trim((string) $validated['nama']),
            'email' => mb_strtolower(trim((string) $validated['email'])),
            'password' => Hash::make((string) $validated['password']),
            'role' => User::ROLE_PEMILIK,
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        $targetUrl = route('pemilik.dasbor');
        $message = 'Akun berhasil dibuat. Selamat datang di Okcek!';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'nama' => $user->nama,
                        'email' => $user->email,
                        'role' => $user->role,
                        'is_active' => $user->is_active,
                    ],
                    'redirect_to' => $targetUrl,
                ],
            ], 201);
        }

        return redirect()
            ->route('pemilik.dasbor')
            ->with('success', $message);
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
