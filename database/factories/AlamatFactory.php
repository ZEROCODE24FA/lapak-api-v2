<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Alamat;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Alamat> */
final class AlamatFactory extends Factory
{
    protected $model = Alamat::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'pengguna_id' => Pengguna::factory()->pembeli(),
            'label' => 'Rumah',
            'nama_penerima' => fake()->name(),
            'telepon' => '08'.fake()->numerify('##########'),
            'jalan' => 'Jl. '.fake()->streetName().' No. '.fake()->numberBetween(1, 99),
            'kota' => 'Surakarta',
            'kode_pos' => fake()->numerify('57###'),
            'utama' => true,
        ];
    }

    /** Alamat kedua dan seterusnya: bukan yang utama. */
    public function cadangan(): static
    {
        return $this->state(fn (array $atribut) => ['label' => 'Kantor', 'utama' => false]);
    }
}
