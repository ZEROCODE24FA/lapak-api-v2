<?php

declare(strict_types=1);

namespace Tests\Pendukung;

use App\Domain\Pesanan\StatusPesanan;
use App\Domain\Uang;
use App\Enums\JenisDompet;
use App\Enums\JenisMutasi;
use App\Enums\StatusPembayaran;
use App\Models\ButirPesanan;
use App\Models\Checkout;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Services\BukuBesar;

/**
 * Keadaan awal bersama untuk uji Sesi 5: sebuah pesanan pada tahap tertentu, lengkap dengan
 * checkout, tagihan, satu butir, dan uangnya di tempat yang benar.
 *
 * Angkanya tetap agar mudah dihitung di kepala: harga satuan Rp 185.000 dan ongkir Rp 12.000.
 * Dua buah berarti subtotal 370.000, total 382.000, komisi 18.500, bagian penjual 363.500.
 *
 * Stok produk TIDAK dikurangi di sini. Uji yang peduli stok mengaturnya pada produknya.
 *
 * Rekonstruksi dari cuplikan modul (hlm. 30-31): isi buat() tidak ditulis di modul.
 */
final class PesananUji
{
    public const HARGA = 185_000;

    public const ONGKIR = 12_000;

    /** Baru checkout: tagihan menunggu, belum ada uang yang masuk. */
    public static function belumDibayar(
        Pengguna $pembeli,
        Produk $produk,
        int $kuantitas = 2,
    ): Pesanan {
        return self::buat($pembeli, $produk, $kuantitas, StatusPembayaran::Menunggu);
    }

    /** Tagihan lunas dan seluruh nilainya sudah berada di escrow. */
    public static function dibayar(Pengguna $pembeli, Produk $produk, int $kuantitas = 2): Pesanan
    {
        $pesanan = self::buat($pembeli, $produk, $kuantitas, StatusPembayaran::Lunas);
        $pesanan->forceFill(['status' => StatusPesanan::Dibayar, 'dibayar_pada' => now()])->save();

        $buku = app(BukuBesar::class);
        $buku->pindahkan(
            $buku->dompetSistem(JenisDompet::Eksternal),
            $buku->dompetSistem(JenisDompet::Escrow),
            Uang::dari($pesanan->total_rupiah),
            JenisMutasi::DanaMasuk,
            $pesanan->nomor,
        );

        return $pesanan;
    }

    private static function buat(
        Pengguna $pembeli,
        Produk $produk,
        int $kuantitas,
        StatusPembayaran $statusTagihan,
    ): Pesanan {
        $subtotal = self::HARGA * $kuantitas;
        $total = $subtotal + self::ONGKIR;

        $checkout = Checkout::factory()->create([
            'pembeli_id' => $pembeli->id,
            'total_rupiah' => $total,
        ]);

        Pembayaran::factory()->create([
            'checkout_id' => $checkout->id,
            'jumlah_rupiah' => $total,
            'status' => $statusTagihan,
            'lunas_pada' => $statusTagihan === StatusPembayaran::Lunas ? now() : null,
        ]);

        // pembeli_id pesanan diturunkan oleh PesananFactory dari checkout-nya.
        $pesanan = Pesanan::factory()->create([
            'checkout_id' => $checkout->id,
            'toko_id' => $produk->toko_id,
            'status' => StatusPesanan::MenungguPembayaran,
            'subtotal_rupiah' => $subtotal,
            'ongkir_rupiah' => self::ONGKIR,
            'total_rupiah' => $total,
        ]);

        // LP-6: nama dan harga dibekukan pada butir, bukan dibaca dari produk.
        ButirPesanan::factory()->create([
            'pesanan_id' => $pesanan->id,
            'produk_id' => $produk->id,
            'nama_produk' => $produk->nama,
            'harga_rupiah' => self::HARGA,
            'kuantitas' => $kuantitas,
            'subtotal_rupiah' => $subtotal,
        ]);

        return $pesanan;
    }
}
