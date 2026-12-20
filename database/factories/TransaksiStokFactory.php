<?php

namespace Database\Factories;

use App\Models\Produk;
use App\Models\Toko;
use App\Models\TransaksiStok;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransaksiStok>
 */
class TransaksiStokFactory extends Factory
{
    /**
     * Definisi status bawaan model TransaksiStok Okcek.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'toko_id' => fn () => TokoFactory::defaultId(),
            'produk_id' => Produk::factory(),
            'user_id' => User::factory(),
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => 10,
            'tanggal' => now('Asia/Jakarta')->toDateString(),
            'catatan' => null,
        ];
    }

    /**
     * Menandai transaksi bertipe barang masuk.
     */
    public function masuk(int $jumlah = 10): static
    {
        return $this->state(fn (array $attributes) => [
            'tipe' => TransaksiStok::TIPE_MASUK,
            'jumlah' => $jumlah,
        ]);
    }

    /**
     * Menandai transaksi bertipe barang keluar.
     */
    public function keluar(int $jumlah = 5, ?string $catatan = 'Penjualan'): static
    {
        return $this->state(fn (array $attributes) => [
            'tipe' => TransaksiStok::TIPE_KELUAR,
            'jumlah' => $jumlah,
            'catatan' => $catatan,
        ]);
    }

    /**
     * Mengikat transaksi beserta produk dan pengguna bawaannya ke toko tertentu.
     */
    public function untukToko(Toko $toko): static
    {
        return $this->state(fn (array $attributes) => [
            'toko_id' => $toko->id,
            'produk_id' => Produk::factory()->untukToko($toko),
            'user_id' => User::factory()->untukToko($toko),
        ]);
    }
}
