<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\StatusPembayaran;
use App\Models\Checkout;
use App\Models\Pembayaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Pembayaran> */
final class PembayaranFactory extends Factory
{
    protected $model = Pembayaran::class;

    public function definition(): array
    {
        return [
            'checkout_id' => Checkout::factory(),
            'kode' => 'BYR-'.$this->faker->unique()->regexify('[A-Z0-9]{10}'),
            'jumlah_rupiah' => 100000,
            'status' => StatusPembayaran::Menunggu,
            'batas_bayar_pada' => now()->addHours(24),
        ];
    }
}
