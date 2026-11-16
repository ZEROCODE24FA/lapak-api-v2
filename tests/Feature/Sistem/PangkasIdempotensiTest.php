<?php

declare(strict_types=1);

use App\Models\KunciIdempotensi;

beforeEach(function () {
    config(['lapak.idempotensi.simpan_hari' => 7]);
});

it('memangkas catatan yang lewat masa simpan dan menyisakan yang masih berlaku', function () {
    $lama = KunciIdempotensi::factory()->create(['created_at' => now()->subDays(8)]);
    $baru = KunciIdempotensi::factory()->create(['created_at' => now()->subDays(6)]);

    $this->artisan('lapak:pangkas-idempotensi')
        ->expectsOutput('1 catatan idempotensi dipangkas.')
        ->assertSuccessful();

    expect(KunciIdempotensi::query()->whereKey($lama->getKey())->exists())->toBeFalse()
        ->and(KunciIdempotensi::query()->whereKey($baru->getKey())->exists())->toBeTrue();
});

it('tidak menghapus apa pun bila semua catatan masih dalam masa simpan', function () {
    KunciIdempotensi::factory()->create(['created_at' => now()->subDay()]);

    $this->artisan('lapak:pangkas-idempotensi')
        ->expectsOutput('0 catatan idempotensi dipangkas.')
        ->assertSuccessful();

    expect(KunciIdempotensi::query()->count())->toBe(1);
});
