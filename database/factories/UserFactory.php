<?php

namespace Database\Factories;

use App\Models\Toko;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Kata sandi bawaan yang dipakai ulang oleh factory.
     */
    protected static ?string $password;

    /**
     * Definisi status bawaan model User Okcek.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'toko_id' => fn () => TokoFactory::defaultId(),
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'staf',
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Menandai akun berperan sebagai Pemilik Toko.
     */
    public function pemilik(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'pemilik',
        ]);
    }

    /**
     * Menandai akun staf dalam kondisi nonaktif (FR-10).
     */
    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Mengikat akun ke toko tertentu.
     */
    public function untukToko(Toko $toko): static
    {
        return $this->state(fn (array $attributes) => [
            'toko_id' => $toko->id,
        ]);
    }
}
