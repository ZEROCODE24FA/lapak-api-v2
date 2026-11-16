<?php

declare(strict_types=1);

use App\Models\Pengguna;
use Illuminate\Support\Facades\Route;

// REKONSTRUKSI: $this->auditor dan $this->sebagai() diasumsikan sudah ada dari uji sebelumnya.
beforeEach(function () {
    $this->auditor = Pengguna::factory()->auditor()->create();
});

it('hanya terbuka bagi auditor: staf keuangan dan admin pun ditolak', function (string $pemegang) {
    $this->sebagai(Pengguna::factory()->{$pemegang}()->create())
        ->getJson('/api/v1/audit')
        ->assertForbidden()
        ->assertJsonPath('galat.kode', 'DITOLAK');
})->with(['pembeli', 'penjual', 'admin', 'keuangan']);

it('menuntut sesi segar (LP-15)', function () {
    $this->sebagai($this->auditor, segar: false)->getJson('/api/v1/audit')
        ->assertForbidden()
        ->assertJsonPath('galat.kode', 'LP-15');
});

it('tidak memiliki satu pun pintu yang menulis ke log audit', function () {
    $menulis = collect(Route::getRoutes())
        ->filter(fn ($rute) => str_starts_with($rute->uri(), 'api/v1/audit'))
        ->flatMap(fn ($rute) => array_diff($rute->methods(), ['GET', 'HEAD']));

    expect($menulis->all())->toBe([]);
});

it('auditor dapat membaca log dan ujung rantainya', function () {
    $this->sebagai($this->auditor)->getJson('/api/v1/audit')->assertOk();
    $this->sebagai($this->auditor)->getJson('/api/v1/audit/rantai')
        ->assertOk()
        ->assertJsonStructure(['data' => ['jumlah', 'hash_terakhir', 'jangkar']]);
});
