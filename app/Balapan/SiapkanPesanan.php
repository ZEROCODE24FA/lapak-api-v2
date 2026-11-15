<?php

declare(strict_types=1);

namespace App\Balapan;

use App\Domain\Pesanan\StatusPesanan;
use App\Domain\Uang;
use App\Enums\JenisDompet;
use App\Enums\JenisMutasi;
use App\Enums\StatusPembayaran;
use App\Models\ButirPesanan;
use App\Models\Checkout;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\Toko;
use App\Services\BukuBesar;
use App\Services\LayananPesanan;
use Illuminate\Support\Str;

/**
 * Keadaan awal bersama skenario balapan Sesi 5: pesanan pada tahap tertentu, lengkap dengan
 * checkout, tagihan lunas, satu butir, dan uangnya di escrow.
 *
 * Angkanya tetap: harga satuan Rp 185.000, ongkir Rp 12.000, kuantitas 2. Subtotal 370.000,
 * total 382.000, komisi 18.500, bagian penjual 363.500. Stok produk TIDAK dikurangi di sini.
 */
trait SiapkanPesanan
{
    /** @return array{pembeli: Pengguna, penjual: Pengguna, toko: Toko} */
    protected function siapkanPihak(): array
    {
        $akhiran = Str::lower(Str::random(8));
        $penjual = Pengguna::factory()->penjual()->create();
        $toko = Toko::factory()->for($penjual, 'pemilik')->create(['slug' => "toko-{$akhiran}"]);
        $pembeli = Pengguna::factory()->pembeli()->create();

        return ['pembeli' => $pembeli, 'penjual' => $penjual, 'toko' => $toko];
    }

    /** Tagihan lunas dan seluruh nilai pesanan sudah berada di escrow. */
    protected function siapkanPesananDibayar(
        Pengguna $pembeli,
        Toko $toko,
        int $stok,
        int $kuantitas = 2,
    ): Pesanan {
        $subtotal = 185_000 * $kuantitas;
        $total = $subtotal + 12_000;

        $produk = Produk::factory()->for($toko)->for(Kategori::query()->firstOrFail())->create([
            'slug' => 'produk-'.Str::lower(Str::random(8)),
            'stok' => $stok,
        ]);

        $checkout = Checkout::factory()->create([
            'pembeli_id' => $pembeli->id,
            'total_rupiah' => $total,
        ]);

        Pembayaran::factory()->create([
            'checkout_id' => $checkout->id,
            'jumlah_rupiah' => $total,
            'status' => StatusPembayaran::Lunas,
            'lunas_pada' => now(),
        ]);

        $pesanan = Pesanan::factory()->create([
            'checkout_id' => $checkout->id,
            'toko_id' => $toko->id,
            'status' => StatusPesanan::MenungguPembayaran,
            'subtotal_rupiah' => $subtotal,
            'ongkir_rupiah' => 12_000,
            'total_rupiah' => $total,
        ]);
        $pesanan->forceFill(['status' => StatusPesanan::Dibayar, 'dibayar_pada' => now()])->save();

        ButirPesanan::factory()->create([
            'pesanan_id' => $pesanan->id,
            'produk_id' => $produk->id,
            'nama_produk' => $produk->nama,
            'harga_rupiah' => 185_000,
            'kuantitas' => $kuantitas,
            'subtotal_rupiah' => $subtotal,
        ]);

        $buku = app(BukuBesar::class);
        $buku->pindahkan(
            $buku->dompetSistem(JenisDompet::Eksternal),
            $buku->dompetSistem(JenisDompet::Escrow),
            Uang::dari($total),
            JenisMutasi::DanaMasuk,
            $pesanan->nomor,
        );

        return $pesanan;
    }

    protected function siapkanPesananDikemas(Pengguna $pembeli, Toko $toko, int $stok): Pesanan
    {
        $pesanan = $this->siapkanPesananDibayar($pembeli, $toko, $stok);
        app(LayananPesanan::class)->kemas($pesanan);

        return $pesanan->refresh();
    }

    protected function siapkanPesananDikirim(Pengguna $pembeli, Toko $toko, int $stok): Pesanan
    {
        $pesanan = $this->siapkanPesananDikemas($pembeli, $toko, $stok);
        app(LayananPesanan::class)->kirim($pesanan, 'JNE-BALAPAN-'.$pesanan->id);

        return $pesanan->refresh();
    }

    protected function saldoSistem(JenisDompet $jenis): int
    {
        return app(BukuBesar::class)->dompetSistem($jenis)->refresh()->saldo_rupiah;
    }
}
