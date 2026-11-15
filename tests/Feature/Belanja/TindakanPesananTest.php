<?php

use App\Domain\Pesanan\StatusPesanan;
use App\Enums\JenisMutasi;
use App\Models\Checkout;
use App\Models\Dompet;
use App\Models\LogAudit;
use App\Models\MutasiSaldo;
use App\Models\Pengguna;
use App\Models\Produk;
use App\Models\Toko;
use App\Services\LayananPesanan;
use Tests\Pendukung\PesananUji;

beforeEach(function () {
    $this->sri = Pengguna::factory()->penjual()->create();
    $this->tokoSri = Toko::factory()->for($this->sri, 'pemilik')->create();
    $this->kain = Produk::factory()->for($this->tokoSri)->create([
        'nama' => 'Kain Batik Cap', 'stok' => 3,
    ]);
    $this->andi = Pengguna::factory()->pembeli()->create();

    // Pesanan Andi di toko Sri: sudah dikirim, dana 382.000 masih di escrow.
    $pesanan = PesananUji::dibayar($this->andi, $this->kain);
    $layanan = app(LayananPesanan::class);
    $layanan->kemas($pesanan);
    $layanan->kirim($pesanan->refresh(), 'JNE-00012345');
    $this->pesanan = $pesanan->refresh();

    $this->alamat = "/api/v1/pesanan/{$this->pesanan->nomor}/terima";
    $this->terima = fn (string $kunci = 'terima-kain-000001') => $this->postJson(
        $this->alamat, [], ['Idempotency-Key' => $kunci],
    );
    $this->batal = fn (string $nomor, string $kunci = 'batal-kain-0000001') => $this->postJson(
        "/api/v1/pesanan/{$nomor}/batal",
        ['alasan' => 'Sudah membeli di tempat lain'],
        ['Idempotency-Key' => $kunci],
    );
    $this->saldo = fn (string $kode) => (int) Dompet::query()->where('kode', $kode)->value('saldo_rupiah');
    $this->saldoSri = fn () => ($this->saldo)("penjual:{$this->sri->id}");
});

it('menyelesaikan pesanan dan melepas dana kepada penjual (LP-12)', function () {
    $this->sebagai($this->andi);

    ($this->terima)()
        ->assertOk()
        ->assertJsonPath('data.status', 'selesai')
        ->assertJsonPath('data.nomor', $this->pesanan->nomor);

    expect(($this->saldo)('escrow'))->toBe(0)
        ->and(($this->saldo)('pendapatan'))->toBe(18_500)
        ->and(($this->saldoSri)())->toBe(363_500)
        ->and($this->pesanan->refresh()->selesai_pada)->not->toBeNull();

    $jejak = LogAudit::query()->sole();

    expect($jejak->peristiwa)->toBe('dana.dilepas')
        ->and($jejak->pelaku_id)->toBe($this->andi->id)
        ->and($jejak->rincian['oleh'])->toBe('pembeli')
        ->and($jejak->rincian['bagian_penjual_rupiah'])->toBe(363_500);
});

it('melepas dana satu kali walau tombolnya ditekan berulang (LP-11)', function () {
    $this->sebagai($this->andi);

    ($this->terima)('terima-kain-000001')->assertOk();
    ($this->terima)('terima-kain-000001')
        ->assertOk()
        ->assertHeader('Idempotency-Replayed', 'true');

    // Kunci berbeda: bukan putaran ulang. Yang menolak sekarang aturan status.
    ($this->terima)('terima-kain-000002')
        ->assertConflict()
        ->assertJsonPath('galat.kode', 'LP-10');

    expect(($this->saldoSri)())->toBe(363_500)->and(LogAudit::query()->count())->toBe(1);
});

it('menjawab 404 untuk pesanan orang lain, dan menolak penjualnya sendiri', function () {
    $dewi = Pengguna::factory()->pembeli()->create();
    $this->sebagai($dewi);
    ($this->terima)()->assertNotFound();

    // Bu Sri memegang peran pembeli dan penjual. Ia bukan pembeli pesanan ini: 404.
    // Penjual tidak pernah dapat melepas dana untuk dirinya sendiri.
    $this->sebagai($this->sri);
    ($this->terima)()->assertNotFound();

    expect($this->pesanan->refresh()->status)->toBe(StatusPesanan::Dikirim)
        ->and(($this->saldo)('escrow'))->toBe(382_000);
});

it('membatalkan pesanan yang belum dikirim: stok dan uang kembali', function () {
    $baru = PesananUji::dibayar($this->andi, $this->kain);
    $this->sebagai($this->andi);

    ($this->batal)($baru->nomor)
        ->assertOk()
        ->assertJsonPath('data.status', 'dibatalkan');

    expect($baru->refresh()->status)->toBe(StatusPesanan::Dibatalkan)
        ->and($baru->alasan_batal)->toBe('Sudah membeli di tempat lain')
        ->and($this->kain->refresh()->stok)->toBe(5)
        // Tinggal pesanan yang sudah dikirim: 382.000.
        ->and(($this->saldo)('escrow'))->toBe(382_000)
        ->and(MutasiSaldo::query()->where('rujukan', $baru->nomor)
            ->where('jenis', JenisMutasi::Pengembalian)->count())->toBe(2)
        ->and(LogAudit::query()->orderBy('id')->pluck('peristiwa')->all())
        ->toBe(['pesanan.dibatalkan', 'dana.dikembalikan']);
});

it('menolak pembatalan setelah pesanan dikirim (LP-10)', function () {
    $this->sebagai($this->andi);

    ($this->batal)($this->pesanan->nomor)
        ->assertConflict()
        ->assertJsonPath('galat.kode', 'LP-10');

    expect($this->pesanan->refresh()->status)->toBe(StatusPesanan::Dikirim)
        ->and(($this->saldo)('escrow'))->toBe(382_000)
        ->and(LogAudit::query()->count())->toBe(0);
});

it('menolak pembatalan tanpa alasan', function () {
    $baru = PesananUji::dibayar($this->andi, $this->kain);
    $this->sebagai($this->andi);

    $this->postJson("/api/v1/pesanan/{$baru->nomor}/batal", [], ['Idempotency-Key' => 'batal-kain-0000002'])
        ->assertUnprocessable();

    expect($baru->refresh()->status)->toBe(StatusPesanan::Dibayar);
});

it('membatalkan checkout yang belum dibayar, dan menolak pengulangan dengan kunci lain', function () {
    $belum = PesananUji::belumDibayar($this->andi, $this->kain);
    $kode = Checkout::query()->findOrFail($belum->checkout_id)->kode;
    $this->sebagai($this->andi);

    $batalCheckout = fn (string $kunci) => $this->postJson(
        "/api/v1/checkout/{$kode}/batal",
        ['alasan' => 'Salah alamat'],
        ['Idempotency-Key' => $kunci],
    );

    $batalCheckout('batal-checkout-0001')->assertOk()->assertJsonPath('data.kode', $kode);

    expect($belum->refresh()->status)->toBe(StatusPesanan::Dibatalkan)
        ->and($this->kain->refresh()->stok)->toBe(5);

    // Tagihannya sudah ditutup: yang menolak sekarang aturan status.
    $batalCheckout('batal-checkout-0002')->assertConflict()->assertJsonPath('galat.kode', 'LP-10');

    expect(LogAudit::query()->where('peristiwa', 'checkout.dibatalkan')->count())->toBe(1);
});

it('menjawab 404 untuk checkout milik orang lain', function () {
    $belum = PesananUji::belumDibayar($this->andi, $this->kain);
    $kode = Checkout::query()->findOrFail($belum->checkout_id)->kode;

    $this->sebagai(Pengguna::factory()->pembeli()->create())
        ->postJson("/api/v1/checkout/{$kode}/batal", ['alasan' => 'Iseng'], ['Idempotency-Key' => 'batal-checkout-0003'])
        ->assertNotFound();

    expect($belum->refresh()->status)->toBe(StatusPesanan::MenungguPembayaran);
});
