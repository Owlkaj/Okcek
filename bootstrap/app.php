<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'role' => EnsureUserHasRole::class,
        ]);

        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureUserIsActive::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureUserHasRole::class);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(function (Request $request): string {
            $user = $request->user();

            if ($user && $user->isPemilik()) {
                return route('pemilik.dasbor');
            }

            return route('stok.index');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], $e->status);
            }

            return null;
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Silakan masuk terlebih dahulu.',
                ], 401);
            }

            return null;
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Akses ditolak. Fitur ini hanya tersedia untuk Pemilik Toko.',
                ], 403);
            }

            return null;
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Data yang diminta tidak ditemukan.',
                ], 404);
            }

            return null;
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            $status = $e->getStatusCode();

            if ($request->expectsJson()) {
                $message = match ($status) {
                    405 => 'Metode permintaan tidak diizinkan untuk alamat ini.',
                    419 => 'Sesi halaman telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.',
                    422 => 'Permintaan tidak dapat diproses. Periksa kembali data yang dikirim.',
                    429 => 'Terlalu banyak permintaan. Silakan tunggu sebentar sebelum mencoba lagi.',
                    default => $status >= 500
                        ? 'Terjadi gangguan pada server. Silakan coba beberapa saat lagi.'
                        : 'Permintaan tidak dapat diproses.',
                };

                return response()->json([
                    'ok' => false,
                    'message' => $message,
                ], $status);
            }

            if ($status >= 500 && ! config('app.debug')) {
                return response()->view('errors.500', [], 500);
            }

            return null;
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if (
                config('app.debug')
                || $e instanceof ValidationException
                || $e instanceof AuthenticationException
                || $e instanceof HttpExceptionInterface
            ) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Terjadi gangguan pada server. Silakan coba beberapa saat lagi.',
                ], 500);
            }

            return response()->view('errors.500', [], 500);
        });
    })->create();
