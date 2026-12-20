<?php

namespace Database\Factories;

use App\Models\Supplier;
use App\Models\Toko;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    /**
     * Definisi status bawaan model Supplier Okcek.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'toko_id' => fn () => TokoFactory::defaultId(),
            'nama' => fake()->company(),
            'kontak' => fake()->phoneNumber(),
        ];
    }

    /**
     * Mengikat pemasok ke toko tertentu.
     */
    public function untukToko(Toko $toko): static
    {
        return $this->state(fn (array $attributes) => [
            'toko_id' => $toko->id,
        ]);
    }
}
