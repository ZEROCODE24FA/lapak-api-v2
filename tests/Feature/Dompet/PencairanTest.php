<?php

declare(strict_types=1);

use App\Domain\Uang;
use App\Enums\JenisDompet;
use App\Enums\JenisMutasi;
use App\Enums\StatusPencairan;
use App\Models\Dompet;
use App\Models\LogAudit;
use App\Models\Pencairan;
use App\Models\Pengguna;
use App\Services\BukuBesar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
    $buku = app(BukuBesar::class);
    $this->sri = Pengguna::factory()->penjual()->create();
    $buku->pindahkan(
        $buku->dompetSistem(JenisDompet::Eksternal),
        $buku->dompetPenjual($this->sri),
        Uang::dari(363_500),
        JenisMutasi::DanaMasuk,
        'AWAL-SRI',
        'Saldo awal pengujian pencairan',
    );

    $this->saldoSri = fn (): int => $buku->dompetPenjual($this->sri)->refresh()->saldo_rupiah;
    $this->saldo = fn (string $kode): int => (int) Dompet::query()
        ->where('kode', $kode)
        ->value('saldo_rupiah');
    $this->ajukan = fn (int $jumlah, string $rekening = 'BPD Jateng 3021 0000 12 a.n. Sri') => $this
        ->withHeader('Idempotency-Key', (string) Str::uuid())
        ->postJson('/api/v1/dompet/pencairan', [
            'jumlah_rupiah' => $jumlah,
            'rekening_tujuan' => $rekening,
        ]);
    $this->kirim = fn (string $uri, array $data = []) => $this
        ->withHeader('Idempotency-Key', (string) Str::uuid())
        ->postJson("/api/v1/{$uri}", $data);
});

it('menolak jumlah di bawah batas minimum tanpa mencatat pengajuan', function () {
    $this->sebagai($this->sri);

    ($this->ajukan)(49_999)->assertUnprocessable()->assertJsonPath('galat.kode', 'LP-16');

    expect(Pencairan::query()->count())->toBe(0);
});

it('menolak jumlah yang melebihi saldo tanpa meninggalkan pengajuan', function () {
    $this->sebagai($this->sri);

    ($this->ajukan)(363_501)->assertConflict()->assertJsonPath('galat.kode', 'LP-13');

    expect(Pencairan::query()->count())->toBe(0)
        ->and(($this->saldoSri)())->toBe(363_500)
        ->and(LogAudit::query()->where('peristiwa', 'like', 'pencairan.%')->count())->toBe(0);
});

it('tidak dapat mengajukan uang yang sama dua kali', function () {
    $this->sebagai($this->sri);

    ($this->ajukan)(200_000)->assertCreated();
    // Saldo yang tersisa 163.500: pengajuan kedua sebesar 200.000 tidak punya sumbernya.
    ($this->ajukan)(200_000)->assertConflict()->assertJsonPath('galat.kode', 'LP-13');
    ($this->ajukan)(163_500)->assertCreated();

    expect(($this->saldoSri)())->toBe(0)->and(($this->saldo)('pencairan'))->toBe(363_500);
});

it('melarang pengaju memutuskan pencairannya sendiri (LP-16)', function () {
    // Bu Sri diangkat menjadi staf keuangan. Izinnya ada; aturannya tetap melarang.
    $sri = Pengguna::factory()->penjual()->keuangan()->create();
    $milikSri = Pencairan::factory()->create(['pengaju_id' => $sri->id]);

    $this->sebagai($sri);

    ($this->kirim)("keuangan/pencairan/{$milikSri->kode}/setujui")
        ->assertForbidden()
        ->assertJsonPath('galat.kode', 'LP-16');

    expect($milikSri->refresh()->status)->toBe(StatusPencairan::Menunggu)
        ->and(LogAudit::query()->where('peristiwa', 'pencairan.disetujui')->count())->toBe(0);
});

it('menyetujui dan menolak pencairan oleh staf keuangan yang berbeda', function () {
    $this->sebagai($this->sri);
    $kode1 = (string) ($this->ajukan)(200_000)->assertCreated()->json('data.kode');
    $kode2 = (string) ($this->ajukan)(100_000)->assertCreated()->json('data.kode');

    $staf = Pengguna::factory()->keuangan()->create();
    $this->sebagai($staf);

    ($this->kirim)("keuangan/pencairan/{$kode1}/setujui")
        ->assertOk()
        ->assertJsonPath('data.status', 'disetujui');
    // Putusan kedua atas pencairan yang sudah diputuskan ditolak 409.
    ($this->kirim)("keuangan/pencairan/{$kode1}/tolak", ['catatan' => 'Terlambat'])
        ->assertConflict()
        ->assertJsonPath('galat.kode', 'LP-16');

    ($this->kirim)("keuangan/pencairan/{$kode2}/tolak", ['catatan' => 'Rekening tidak sesuai'])
        ->assertOk()
        ->assertJsonPath('data.status', 'ditolak');

    expect(($this->saldoSri)())->toBe(163_500)
        ->and(($this->saldo)('pencairan'))->toBe(0);
});
