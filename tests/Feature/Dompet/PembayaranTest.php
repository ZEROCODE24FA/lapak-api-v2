<?php

declare(strict_types=1);

use App\Enums\StatusPembayaran;
use App\Http\Resources\PembayaranResource;
use App\Models\Checkout;
use App\Models\Pembayaran;
use App\Services\LayananPembayaran;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('layanan pembayaran membuat tagihan baru untuk checkout', function () {
    $checkout = Checkout::factory()->create(['total_rupiah' => 150000]);
    // Menggunakan app() agar dependensi disuntikkan secara otomatis
    $layanan = app(LayananPembayaran::class);

    $pembayaran = $layanan->buat($checkout);

    expect($pembayaran->checkout_id)->toBe($checkout->id)
        ->and($pembayaran->status)->toBe(StatusPembayaran::Menunggu)
        ->and($pembayaran->jumlah_rupiah)->toBe(150000);
});

test('resource pembayaran mengubah model menjadi representasi API', function () {
    $pembayaran = Pembayaran::factory()->create();

    $array = (new PembayaranResource($pembayaran))->toArray(request());

    expect($array)->toHaveKeys(['kode', 'status', 'jumlah', 'batas_bayar_pada', 'lunas_pada']);
});
