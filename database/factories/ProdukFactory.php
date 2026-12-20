<?php

namespace Database\Factories;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Supplier;
use App\Models\Toko;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Produk>
 */
class ProdukFactory extends Factory
{
    /**
     * Definisi status bawaan model Produk Okcek.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'toko_id' => fn () => TokoFactory::defaultId(),
            'nama' => ucfirst(fake()->words(2, true)).' '.fake()->numberBetween(10, 99),
            'satuan' => fake()->randomElement(['pcs', 'lembar', 'rim', 'pak', 'rol']),
            'stok_saat_ini' => 10,
            'stok_minimum' => 5,
            'kategori_id' => Kategori::factory(),
            'supplier_id' => Supplier::factory(),
        ];
    }

    /**
     * Menandai produk berada di bawah atau sama dengan batas stok minimum.
     */
    public function diBawahMinimum(): static
    {
        return $this->state(fn (array $attributes) => [
            'stok_saat_ini' => 3,
            'stok_minimum' => 10,
        ]);
    }

    /**
     * Mengikat produk beserta kategori dan pemasok bawaannya ke toko tertentu.
     */
    public function untukToko(Toko $toko): static
    {
        return $this->state(fn (array $attributes) => [
            'toko_id' => $toko->id,
            'kategori_id' => Kategori::factory()->state(['toko_id' => $toko->id]),
            'supplier_id' => Supplier::factory()->state(['toko_id' => $toko->id]),
        ]);
    }
}
