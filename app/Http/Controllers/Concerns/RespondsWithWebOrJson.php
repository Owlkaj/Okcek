<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait RespondsWithWebOrJson
{
    /**
     * Mengirim balasan sukses sesuai tipe permintaan (JSON atau Redirect Blade).
     *
     * @param  array<string, mixed>  $routeParams
     * @param  array<string, mixed>  $flashExtra
     */
    protected function respondSuccess(
        Request $request,
        string $redirectRoute,
        string $message,
        mixed $data = null,
        int $status = 200,
        array $routeParams = [],
        array $flashExtra = []
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'data' => $data,
            ], $status);
        }

        $redirect = redirect()
            ->route($redirectRoute, $routeParams)
            ->with('status', $message);

        foreach ($flashExtra as $key => $value) {
            $redirect->with($key, $value);
        }

        return $redirect;
    }

    /**
     * Mengirim balasan gagal aturan bisnis sesuai tipe permintaan (422 JSON atau banner error Blade).
     *
     * @param  array<string, list<string>>  $errors
     * @param  array<string, mixed>  $routeParams
     */
    protected function respondBusinessError(
        Request $request,
        string $redirectRoute,
        string $message,
        array $errors = [],
        int $status = 422,
        array $routeParams = []
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            $payload = [
                'ok' => false,
                'message' => $message,
            ];

            if ($errors !== []) {
                $payload['errors'] = $errors;
            }

            return response()->json($payload, $status);
        }

        return redirect()
            ->route($redirectRoute, $routeParams)
            ->with('error_banner', $message);
    }

    /**
     * Memeriksa apakah QueryException berasal dari pelanggaran foreign key (PostgreSQL 23503 / SQLite 23000).
     */
    protected function isForeignKeyViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());

        return in_array($sqlState, ['23503', '23000'], true);
    }
}
