<?php

namespace Database\Factories;

use App\Models\Toko;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Toko>
 */
class TokoFactory extends Factory
{
    /**
     * Nama toko bawaan yang dipakai bersama oleh factory lain dalam satu basis data uji.
     */
    public const NAMA_DEFAULT = 'Toko Utama';

    /**
     * Definisi status bawaan model Toko Okcek.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => 'Toko '.fake()->unique()->lastName(),
        ];
    }

    /**
     * Mengambil ID toko bawaan, membuatnya bila belum tersedia.
     *
     * Factory data operasional lain memakai toko bawaan yang sama agar data uji
     * saling terhubung tanpa perlu menyebut toko secara eksplisit.
     */
    public static function defaultId(): int
    {
        $toko = Toko::query()->where('nama', self::NAMA_DEFAULT)->first();

        if ($toko === null) {
            $toko = Toko::query()->create(['nama' => self::NAMA_DEFAULT]);
        }

        return (int) $toko->id;
    }
}
