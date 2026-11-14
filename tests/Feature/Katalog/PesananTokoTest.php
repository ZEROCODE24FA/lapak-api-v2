<?php

use App\Domain\Pesanan\StatusPesanan;
use App\Models\Dompet;
use App\Models\Pengguna;
use App\Models\Produk;
use App\Models\Toko;
use Tests\Pendukung\PesananUji;

beforeEach(function () {
    $this->sri = Pengguna::factory()->penjual()->create();
    $this->tokoSri = Toko::factory()->for($this->sri, 'pemilik')->create();
    $this->kain = Produk::factory()->for($this->tokoSri)->create([
        'nama' => 'Kain Batik Cap', 'stok' => 3,
    ]);
    $this->andi = Pengguna::factory()->create();

    // Pesanan Andi di toko Sri: sudah dibayar, dana 382.000 di escrow.
    $this->pesanan = PesananUji::dibayar($this->andi, $this->kain);

    $this->alamat = fn (string $akhiran = '') => "/api/v1/toko-saya/pesanan/{$this->pesanan->nomor}{$akhiran}";

    $this->batal = fn () => $this->postJson(
        ($this->alamat)('/batal'),
        ['alasan' => 'Stok habis'],
        ['Idempotency-Key' => 'batal-pesanan-0001'],
    );

    // Kode dompet: 'escrow', 'pendapatan', 'eksternal', atau "penjual:{id}".
    $this->saldo = fn (string $kode) => (int) Dompet::query()->where('kode', $kode)->value('saldo_rupiah');
});

it('menahan alamat kirim sampai pesanan dibayar', function () {
    $belum = PesananUji::belumDibayar($this->andi, $this->kain);

    $this->sebagai($this->sri)->getJson("/api/v1/toko-saya/pesanan/{$belum->nomor}")
        ->assertOk()
        ->assertJsonPath('data.status', 'menunggu_pembayaran')
        ->assertJsonPath('data.alamat_kirim', null)
        ->assertJsonPath('data.tindakan', []);
});

it('menjawab 404 untuk pesanan toko lain pada setiap pintu', function () {
    $wulan = Pengguna::factory()->penjual()->create();
    Toko::factory()->for($wulan, 'pemilik')->create();
    $this->sebagai($wulan);

    $this->getJson(($this->alamat)())->assertNotFound();
    $this->postJson(($this->alamat)('/kemas'))->assertNotFound();
    $this->postJson(($this->alamat)('/kirim'), ['nomor_resi' => 'JNE-00012345'])->assertNotFound();
    ($this->batal)()->assertNotFound();

    expect($this->pesanan->refresh()->status)->toBe(StatusPesanan::Dibayar);
});

it('mengemas lalu mengirim, dan menolak melompati urutan (LP-10)', function () {
    $this->sebagai($this->sri);

    // Belum dikemas: tidak dapat langsung dikirim.
    $this->postJson(($this->alamat)('/kirim'), ['nomor_resi' => 'JNE-00012345'])
        ->assertConflict()
        ->assertJsonPath('galat.kode', 'LP-10');

    $this->postJson(($this->alamat)('/kemas'))
        ->assertOk()
        ->assertJsonPath('data.status', 'dikemas')
        ->assertJsonPath('data.tindakan', ['dikirim', 'dibatalkan']);

    // Mengulang "kemas" bukan galat server, melainkan 409: statusnya memang sudah berpindah.
    $this->postJson(($this->alamat)('/kemas'))->assertConflict();

    $this->postJson(($this->alamat)('/kirim'), ['nomor_resi' => ' jne-00012345 '])
        ->assertOk()
        ->assertJsonPath('data.status', 'dikirim')
        ->assertJsonPath('data.nomor_resi', 'JNE-00012345')
        ->assertJsonPath('data.tindakan', []);

    // Mengemas dan mengirim tidak memindahkan uang: dana tetap ditahan (LP-12).
    expect(($this->saldo)('escrow'))->toBe(382_000);
});
