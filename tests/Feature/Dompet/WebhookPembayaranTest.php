<?php

declare(strict_types=1);

use App\Domain\Pesanan\StatusPesanan;
use App\Enums\JenisDompet;
use App\Enums\JenisMutasi;
use App\Enums\StatusPembayaran;
use App\Models\Checkout;
use App\Models\LogAudit;
use App\Models\MutasiSaldo;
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

it('membukukan lalu mengembalikan uang yang tiba setelah tagihan ditutup', function (
    StatusPembayaran $ditutup,
) {
    $checkout = Checkout::factory()->create(['total_rupiah' => 150000]);

    $pesanan = Pesanan::factory()->make();
    $pesanan->forceFill([
        'nomor' => 'PSN-BATAL-1',
        'total_rupiah' => 150000,
        'status' => StatusPesanan::Dibatalkan,
    ]);
    $checkout->pesanan()->save($pesanan);

    $pembayaran = app(LayananPembayaran::class)->buat($checkout);
    $pembayaran->forceFill(['status' => $ditutup])->save();

    $buku = app(BukuBesar::class);
    $escrowAwal = $buku->dompetSistem(JenisDompet::Escrow)->saldo_rupiah;
    $eksternalAwal = $buku->dompetSistem(JenisDompet::Eksternal)->saldo_rupiah;
    $statusPesanan = $checkout->pesanan()->pluck('status', 'nomor')->all();

    panggilWebhook([
        'id_peristiwa' => 'evt-terlambat-1',
        'kode_pembayaran' => $pembayaran->kode,
        'jumlah_rupiah' => 150000,
    ])->assertOk()->assertJsonPath('data.hasil', 'dikembalikan');

    $mutasi = MutasiSaldo::query()
        ->where('rujukan', $pembayaran->kode)
        ->orderBy('id')
        ->get();

    expect($pembayaran->refresh()->status)->toBe(StatusPembayaran::Dikembalikan)
        ->and($mutasi->pluck('jenis')->unique()->values()->all())
        ->toBe([JenisMutasi::DanaMasuk, JenisMutasi::Pengembalian])
        ->and($mutasi)->toHaveCount(4)
        ->and($mutasi->pluck('rujukan')->unique()->all())->toBe([$pembayaran->kode])
        ->and($buku->dompetSistem(JenisDompet::Escrow)->saldo_rupiah)->toBe($escrowAwal)
        ->and($buku->dompetSistem(JenisDompet::Eksternal)->saldo_rupiah)->toBe($eksternalAwal)
        ->and($checkout->pesanan()->pluck('status', 'nomor')->all())->toBe($statusPesanan);

    $jejak = LogAudit::query()
        ->where('peristiwa', 'pembayaran.dikembalikan')
        ->sole();

    expect($jejak->sasaran)->toBe("pembayaran: {$pembayaran->kode}")
        ->and($jejak->rincian['status_tagihan'])->toBe($ditutup->value);
})->with([
    'kedaluwarsa' => [StatusPembayaran::Kedaluwarsa],
    'dibatalkan pembeli' => [StatusPembayaran::Dibatalkan],
]);

it('mengembalikan satu kali walau kabar terlambat itu dikirim ulang', function () {
    $checkout = Checkout::factory()->create(['total_rupiah' => 150000]);
    $pembayaran = app(LayananPembayaran::class)->buat($checkout);
    $pembayaran->forceFill(['status' => StatusPembayaran::Kedaluwarsa])->save();

    $data = [
        'id_peristiwa' => 'evt-terlambat-ulang',
        'kode_pembayaran' => $pembayaran->kode,
        'jumlah_rupiah' => 150000,
    ];

    panggilWebhook($data)->assertOk()->assertJsonPath('data.hasil', 'dikembalikan');
    panggilWebhook($data)->assertOk()->assertJsonPath('data.hasil', 'sudah_dikembalikan');

    expect(MutasiSaldo::query()->where('rujukan', $pembayaran->kode)->count())->toBe(4)
        ->and(LogAudit::query()->where('peristiwa', 'pembayaran.dikembalikan')->count())->toBe(1);
});
