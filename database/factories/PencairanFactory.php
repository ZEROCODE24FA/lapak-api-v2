<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\StatusPencairan;
use App\Models\Pencairan;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pencairan>
 */
class PencairanFactory extends Factory
{
    protected $model = Pencairan::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kode' => 'CAIR-'.Str::ulid(),
            'pengaju_id' => Pengguna::factory()->penjual(),
            'jumlah_rupiah' => 100_000,
            'rekening_tujuan' => 'BPD Jateng 3021 0000 12 a.n. Penjual Contoh',
            'status' => StatusPencairan::Menunggu,
        ];
    }
}
