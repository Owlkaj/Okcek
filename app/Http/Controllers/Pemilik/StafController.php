<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Concerns\RespondsWithWebOrJson;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pemilik\StoreStafRequest;
use App\Http\Requests\Pemilik\UpdateStafPasswordRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StafController extends Controller
{
    use RespondsWithWebOrJson;

    /**
     * Menampilkan daftar akun staf gudang (FR-10).
     */
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $tokoId = (int) $request->user()->toko_id;

        $stafList = User::query()
            ->untukToko($tokoId)
            ->where('role', User::ROLE_STAF)
            ->withCount(['transaksiStok' => fn ($query) => $query->untukToko($tokoId)])
            ->orderByDesc('is_active')
            ->orderBy('nama')
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Daftar akun staf gudang berhasil dimuat.',
                'data' => [
                    'stafList' => $stafList->map(fn (User $staf): array => [
                        'id' => $staf->id,
                        'nama' => $staf->nama,
                        'email' => $staf->email,
                        'is_active' => $staf->is_active,
                        'transaksi_stok_count' => $staf->transaksi_stok_count,
                        'created_at' => $staf->created_at?->toIso8601String(),
                    ])->values(),
                ],
            ]);
        }

        return view('pemilik.staf', [
            'activeMenu' => 'staf',
            'stafList' => $stafList,
        ]);
    }

    /**
     * Membuat akun staf gudang baru dengan status aktif (FR-10).
     */
    public function store(StoreStafRequest $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validated();

        $staf = User::query()->create([
            'toko_id' => (int) $request->user()->toko_id,
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => User::ROLE_STAF,
            'is_active' => true,
        ]);

        return $this->respondSuccess(
            $request,
            'pemilik.staf.index',
            "Akun staf \"{$staf->nama}\" berhasil dibuat.",
            [
                'id' => $staf->id,
                'nama' => $staf->nama,
                'email' => $staf->email,
                'role' => $staf->role,
                'is_active' => $staf->is_active,
                'toko_id' => $staf->toko_id,
            ],
            201,
            [],
            ['saved_row_id' => $staf->id]
        );
    }

    /**
     * Mengaktifkan atau menonaktifkan akun staf sekaligus membersihkan sesi aktifnya (FR-10).
     */
    public function toggleStatus(Request $request, User $user): JsonResponse|RedirectResponse
    {
        Gate::authorize('toggleStatus', $user);

        if ($user->id === $request->user()->id || $user->isPemilik()) {
            $message = 'Akun Pemilik Toko atau akun Anda sendiri tidak dapat dinonaktifkan melalui menu akun staf.';

            return $this->respondBusinessError(
                $request,
                'pemilik.staf.index',
                $message,
                ['user' => [$message]],
                422
            );
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $message = $user->is_active
            ? "Akun staf \"{$user->nama}\" telah diaktifkan kembali."
            : "Akun staf \"{$user->nama}\" berhasil dinonaktifkan dan sesinya dihentikan.";

        return $this->respondSuccess(
            $request,
            'pemilik.staf.index',
            $message,
            [
                'id' => $user->id,
                'nama' => $user->nama,
                'is_active' => $user->is_active,
                'toko_id' => $user->toko_id,
            ],
            200,
            [],
            ['saved_row_id' => $user->id]
        );
    }

    /**
     * Memperbarui kata sandi akun staf, merotasi remember_token, dan menghapus sesi DB milik staf (FR-10).
     */
    public function updatePassword(UpdateStafPasswordRequest $request, User $user): JsonResponse|RedirectResponse
    {
        Gate::authorize('updatePassword', $user);

        if ($user->id === $request->user()->id || $user->isPemilik()) {
            $message = 'Kata sandi akun Pemilik Toko atau akun Anda sendiri tidak dapat diubah melalui menu akun staf.';

            return $this->respondBusinessError(
                $request,
                'pemilik.staf.index',
                $message,
                ['user' => [$message]],
                422
            );
        }

        $validated = $request->validated();

        $user->password = $validated['password'];
        $user->setRememberToken(Str::random(60));
        $user->save();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return $this->respondSuccess(
            $request,
            'pemilik.staf.index',
            "Kata sandi akun staf \"{$user->nama}\" berhasil diperbarui.",
            [
                'id' => $user->id,
                'nama' => $user->nama,
                'toko_id' => $user->toko_id,
            ],
            200,
            [],
            ['saved_row_id' => $user->id]
        );
    }
}
