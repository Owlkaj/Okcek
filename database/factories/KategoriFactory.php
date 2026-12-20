<?php

namespace Database\Factories;

use App\Models\Kategori;
use App\Models\Toko;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kategori>
 */
class KategoriFactory extends Factory
{
    /**
     * Definisi status bawaan model Kategori Okcek.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'toko_id' => fn () => TokoFactory::defaultId(),
            'nama' => ucfirst(fake()->word()).' '.fake()->unique()->numberBetween(100, 99999),
        ];
    }

    /**
     * Mengikat kategori ke toko tertentu.
     */
    public function untukToko(Toko $toko): static
    {
        return $this->state(fn (array $attributes) => [
            'toko_id' => $toko->id,
        ]);
    }
}
