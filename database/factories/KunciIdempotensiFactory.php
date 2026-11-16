<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\KunciIdempotensi;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<KunciIdempotensi>
 */
final class KunciIdempotensiFactory extends Factory
{
    protected $model = KunciIdempotensi::class;

    public function definition(): array
    {
        $rute = 'POST api/v1/checkout';
        $badanRespons = '{}';

        return [
            'pengguna_id' => Pengguna::factory(),
            'kunci' => Str::random(32),
            'rute' => $rute,
            'sidik' => hash('sha256', $rute."\n".$badanRespons),
            'kode_status' => 200,
            'badan_respons' => $badanRespons,
        ];
    }
}
