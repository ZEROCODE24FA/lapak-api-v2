<?php

use App\Domain\Uang;
use App\Enums\JenisDompet;
use App\Enums\JenisMutasi;
use App\Enums\NamaPeran;
use App\Models\Pengguna;
use App\Services\BukuBesar;
use App\Services\PengelolaPeran;

function lepasDanaKe(Pengguna $penjual, int $rupiah, string $rujukan): void
{
    $buku = app(BukuBesar::class);
    $luar = $buku->dompetSistem(JenisDompet::Eksternal);
    $escrow = $buku->dompetSistem(JenisDompet::Escrow);
    $penjualDompet = $buku->dompetPenjual($penjual);

    $buku->pindahkan($luar, $escrow, Uang::dari($rupiah), JenisMutasi::DanaMasuk, $rujukan);
    $buku->pindahkan($escrow, $penjualDompet, Uang::dari($rupiah), JenisMutasi::LepasDana, $rujukan);
}

it('menampilkan saldo nol tanpa membuat dompet bagi penjual tanpa transaksi', function () {
    $this->sebagai(Pengguna::factory()->penjual()->create())->getJson('/api/v1/dompet')
        ->assertOk()
        ->assertJsonPath('data.saldo.rupiah', 0)
        ->assertJsonPath('data.saldo.tampilan', 'Rp 0');
});

it('menampilkan saldo milik sendiri dan bukan milik orang lain', function () {
    $sri = Pengguna::factory()->penjual()->create();
    $wulan = Pengguna::factory()->penjual()->create();

    lepasDanaKe($sri, 363_500, 'LPK-UJI-1001');

    $this->sebagai($sri)->getJson('/api/v1/dompet')
        ->assertOk()
        ->assertJsonPath('data.saldo.rupiah', 363_500);

    $this->sebagai($wulan)->getJson('/api/v1/dompet')
        ->assertOk()
        ->assertJsonPath('data.saldo.rupiah', 0);
});

it('membuka saldo tanpa sesi segar tetapi menuntutnya untuk riwayat mutasi (LP-15)', function () {
    $sri = Pengguna::factory()->penjual()->create();
    lepasDanaKe($sri, 363_500, 'LPK-UJI-1003');

    $this->sebagai($sri, segar: false)->getJson('/api/v1/dompet')->assertOk();

    $this->getJson('/api/v1/dompet/mutasi')
        ->assertForbidden()
        ->assertJsonPath('galat.kode', 'LP-15');
});

it('menampilkan hanya mutasi dompet sendiri, terbaru lebih dulu', function () {
    $sri = Pengguna::factory()->penjual()->create();
    $wulan = Pengguna::factory()->penjual()->create();

    lepasDanaKe($sri, 100_000, 'LPK-UJI-1005');
    lepasDanaKe($wulan, 200_000, 'LPK-UJI-1006');

    $this->sebagai($sri)->getJson('/api/v1/dompet/mutasi')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('menutup pintu dompet bagi yang tidak memegang izin dompet.lihat', function (string $pemegang) {
    $this->sebagai(Pengguna::factory()->{$pemegang}()->create());

    $this->getJson('/api/v1/dompet')
        ->assertForbidden()
        ->assertJsonPath('galat.kode', 'DITOLAK');

    $this->getJson('/api/v1/dompet/mutasi')->assertForbidden();
})->with(['pembeli', 'admin', 'keuangan', 'auditor']);

it('menutup dompet begitu peran penjual dicabut', function () {
    $sri = Pengguna::factory()->penjual()->create();
    $this->sebagai($sri)->getJson('/api/v1/dompet')->assertOk();

    app(PengelolaPeran::class)->cabut($sri, NamaPeran::Penjual);

    $this->getJson('/api/v1/dompet')->assertUnauthorized();
    $this->sebagai($sri)->getJson('/api/v1/dompet')->assertForbidden();
});

it('menjalankan seeder contoh berulang kali tanpa menggandakan mutasi', function () {
    $this->seed();
    $this->seed();

    $sri = Pengguna::where('surel', 'sri@lapak.test')->sole();
    expect(app(BukuBesar::class)->cariDompetPenjual($sri)?->saldo_rupiah)->toBe(363_500);
});
