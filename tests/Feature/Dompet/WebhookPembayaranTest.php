<?php

declare(strict_types=1);

use App\Domain\Pesanan\StatusPesanan;
use App\Enums\JenisDompet;
use App\Enums\StatusPembayaran;
use App\Models\Checkout;
use App\Models\Pesanan;
use App\Services\BukuBesar;
use App\Services\LayananPembayaran;
use App\Services\TandaTanganGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['lapak.gateway.rahasia' => 'rahasia-uji-webhook']);
    $this->seed();
});

function panggilWebhook(array $data, ?string $tanda = null)
{
    $badan = json_encode($data);
    $tanda ??= app(TandaTanganGateway::class)->buat($badan);

    return test()->postJson('/api/v1/webhook/pembayaran', $data, [
        TandaTanganGateway::HEADER => $tanda,
    ]);
}

it('menolak webhook tanpa tanda tangan atau tanda tangan salah', function () {
    $data = ['id_peristiwa' => '1', 'kode_pembayaran' => 'BYR-1', 'jumlah_rupiah' => 10000];

    test()->postJson('/api/v1/webhook/pembayaran', $data)->assertStatus(401);
    panggilWebhook($data, 't='.now()->getTimestamp().',v1=asal')->assertStatus(401);
});

it('melunasi tagihan dan menahan dana di escrow', function () {
    $checkout = Checkout::factory()->create(['total_rupiah' => 150000]);

    // Solusi paling ampuh: Gunakan factory()->make() agar semua kolom wajib (pembeli, toko, dll) otomatis terisi,
    // lalu timpa khusus bagian yang kita uji saja.
    $pesanan = Pesanan::factory()->make();
    $pesanan->forceFill([
        'nomor' => 'PSN-1',
        'total_rupiah' => 150000,
        'status' => StatusPesanan::MenungguPembayaran,
    ]);
    $checkout->pesanan()->save($pesanan);

    $layanan = app(LayananPembayaran::class);
    $buku = app(BukuBesar::class);

    $pembayaran = $layanan->buat($checkout);
    $escrowAwal = $buku->dompetSistem(JenisDompet::Escrow)->saldo_rupiah;

    $respons = panggilWebhook([
        'id_peristiwa' => Str::random(10),
        'kode_pembayaran' => $pembayaran->kode,
        'jumlah_rupiah' => 150000,
    ]);

    $respons->assertOk();

    expect($pembayaran->refresh()->status)->toBe(StatusPembayaran::Lunas);
    expect($pesanan->refresh()->status)->toBe(StatusPesanan::Dibayar);

    $escrowBaru = $buku->dompetSistem(JenisDompet::Escrow)->saldo_rupiah;
    expect($escrowBaru - $escrowAwal)->toBe(150000);
});

it('menolak pembayaran dengan jumlah yang tidak cocok', function () {
    $checkout = Checkout::factory()->create(['total_rupiah' => 150000]);
    $layanan = app(LayananPembayaran::class);

    $pembayaran = $layanan->buat($checkout);

    panggilWebhook([
        'id_peristiwa' => Str::random(10),
        'kode_pembayaran' => $pembayaran->kode,
        'jumlah_rupiah' => 10000,
    ])->assertStatus(422);

    expect($pembayaran->refresh()->status)->toBe(StatusPembayaran::Menunggu);
});
