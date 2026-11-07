<?php

declare(strict_types=1);

namespace App\Balapan;

use App\Enums\NamaPeran;
use App\Models\Alamat;
use App\Models\Checkout;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\Toko;
use App\Services\LayananKeranjang;
use App\Services\PenerbitSesi;
use App\Services\PengelolaPeran;
use Illuminate\Support\Str;

/**
 * RebutanStok yang dijalankan lewat seluruh lapisan: dua belas pembeli berbeda, masing-masing
 * dengan sesi, keranjang, alamat, dan Idempotency-Key sendiri, berebut lima barang terakhir.
 * Aturannya (LP-4, LP-7): jumlah checkout, pesanan, dan tagihan sama dengan jumlah jawaban 201.
 */
final class RebutanCheckout implements SkenarioBalapan
{
    use PanggilHttp;

    private const STOK_AWAL = 5;

    public function keterangan(): string
    {
        return 'Dua belas pembeli melakukan checkout atas '.self::STOK_AWAL.' barang: tepat sebanyak itu yang lahir';
    }

    public function proses(): int
    {
        return 12;
    }

    public function siapkan(): array
    {
        $akhiran = Str::lower(Str::random(8));
        $toko = Toko::factory()->create(['slug' => "toko-{$akhiran}"]);
        $produk = Produk::factory()->for($toko)->for(Kategori::query()->firstOrFail())->create([
            'slug' => "produk-{$akhiran}", 'stok' => self::STOK_AWAL, 'harga_rupiah' => 50_000,
        ]);

        $pembeli = [];
        foreach (range(1, $this->proses()) as $ke) {
            $orang = new Pengguna([
                'nama' => "Pembeli Balapan {$ke}",
                'surel' => 'balapan-'.Str::lower(Str::random(10)).'@lapak.test',
                'kata_sandi' => Str::random(24),
            ]);
            $orang->save();
            app(PengelolaPeran::class)->beri($orang, NamaPeran::Pembeli);

            // Kunci diterbitkan SETELAH peran diberikan: pemberian peran mencabut sesi lama.
            [, $kunciSesi] = app(PenerbitSesi::class)->terbitkan($orang, 'Uji balapan');

            $alamat = Alamat::factory()->for($orang, 'pengguna')->create();
            app(LayananKeranjang::class)->aturButir($orang, $produk->id, 1);

            $pembeli[] = [
                'id' => $orang->id,
                'alamat' => $alamat->id,
                'kunci_sesi' => $kunciSesi,
                'kunci_idempotensi' => 'rebutan-'.Str::lower(Str::random(24)),
            ];
        }

        return ['produk' => $produk->id, 'pembeli' => $pembeli];
    }

    public function jalankan(array $konteks, int $nomor): string
    {
        $saya = $konteks['pembeli'][$nomor - 1];

        [$status, $json] = $this->panggil('POST', '/api/v1/checkout', ['alamat_id' => $saya['alamat']], [
            'Authorization' => 'Bearer '.$saya['kunci_sesi'],
            'Idempotency-Key' => $saya['kunci_idempotensi'],
        ]);

        return $this->ringkas($status, $json);
    }

    public function periksa(array $konteks, array $hasil): array
    {
        $berhasil = count(array_filter($hasil, fn (string $h) => $h === '201'));
        $idPembeli = array_column($konteks['pembeli'], 'id');

        $checkout = Checkout::query()->whereIn('pembeli_id', $idPembeli);
        $jumlahCheckout = (clone $checkout)->count();
        $idCheckout = (clone $checkout)->pluck('id');
        $jumlahPesanan = Pesanan::query()->whereIn('checkout_id', $idCheckout)->count();
        $jumlahTagihan = Pembayaran::query()->whereIn('checkout_id', $idCheckout)->count();
        $stok = Produk::query()->findOrFail($konteks['produk'])->stok;
        $awal = self::STOK_AWAL;

        $pelanggaran = [];
        if ($berhasil > $awal) {
            $pelanggaran[] = "{$berhasil} checkout berhasil, padahal barangnya hanya {$awal}.";
        }
        if ($jumlahCheckout !== $berhasil || $jumlahPesanan !== $berhasil || $jumlahTagihan !== $berhasil) {
            $pelanggaran[] = "Jawaban 201 ada {$berhasil}, tetapi lahir {$jumlahCheckout} checkout, "
                ."{$jumlahPesanan} pesanan, dan {$jumlahTagihan} tagihan.";
        }
        if ($stok !== $awal - $berhasil) {
            $pelanggaran[] = "Stok akhir {$stok}, seharusnya ".($awal - $berhasil).'.';
        }

        return $pelanggaran;
    }
}
