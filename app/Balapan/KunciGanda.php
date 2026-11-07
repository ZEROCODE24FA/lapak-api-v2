<?php

declare(strict_types=1);

namespace App\Balapan;

use App\Enums\NamaPeran;
use App\Models\Alamat;
use App\Models\Checkout;
use App\Models\Kategori;
use App\Models\Pengguna;
use App\Models\Produk;
use App\Models\Toko;
use App\Services\LayananKeranjang;
use App\Services\PenerbitSesi;
use App\Services\PengelolaPeran;
use Illuminate\Support\Str;

/**
 * Pembeli menekan "bayar" berkali-kali dengan Idempotency-Key yang sama, sebelum satu pun selesai.
 * Aturannya (LP-11): tepat satu checkout, tepat satu proses yang merasa pertama, semua menerima
 * jawaban yang sama.
 */
final class KunciGanda implements SkenarioBalapan
{
    use PanggilHttp;

    public function keterangan(): string
    {
        return 'Enam permintaan dengan Idempotency-Key yang sama: satu checkout, satu jawaban';
    }

    public function proses(): int
    {
        return 6;
    }

    public function siapkan(): array
    {
        $akhiran = Str::lower(Str::random(8));
        $toko = Toko::factory()->create(['slug' => "toko-{$akhiran}"]);
        $produk = Produk::factory()->for($toko)->for(Kategori::query()->firstOrFail())->create([
            'slug' => "produk-{$akhiran}", 'stok' => 50, 'harga_rupiah' => 50_000,
        ]);

        $pembeli = new Pengguna([
            'nama' => 'Pembeli Balapan',
            'surel' => 'balapan-'.Str::lower(Str::random(10)).'@lapak.test',
            'kata_sandi' => Str::random(24),
        ]);
        $pembeli->save();
        app(PengelolaPeran::class)->beri($pembeli, NamaPeran::Pembeli);

        // Kunci diterbitkan SETELAH peran diberikan: pemberian peran mencabut sesi lama.
        [, $kunciSesi] = app(PenerbitSesi::class)->terbitkan($pembeli, 'Uji balapan');

        $alamat = Alamat::factory()->for($pembeli, 'pengguna')->create();
        app(LayananKeranjang::class)->aturButir($pembeli, $produk->id, 2);

        return [
            'pembeli' => $pembeli->id,
            'produk' => $produk->id,
            'alamat' => $alamat->id,
            'kunci_sesi' => $kunciSesi,
            'kunci_idempotensi' => 'kunci-ganda-'.Str::lower(Str::random(20)),
        ];
    }

    public function jalankan(array $konteks, int $nomor): string
    {
        $badan = ['alamat_id' => $konteks['alamat']];

        [$status, $json, $header] = $this->panggil('POST', '/api/v1/checkout', $badan, [
            'Authorization' => 'Bearer '.$konteks['kunci_sesi'],
            'Idempotency-Key' => $konteks['kunci_idempotensi'],
        ]);

        if ($status !== 201) {
            return $this->ringkas($status, $json);
        }

        $jenis = isset($header['idempotency-replayed']) ? 'ulangan' : 'pertama';

        // Kode checkout ikut dicatat: semua proses harus menerima checkout YANG SAMA.
        return "201 {$jenis} ".substr($json['data']['kode'], -6);
    }

    public function periksa(array $konteks, array $hasil): array
    {
        $checkout = Checkout::query()->where('pembeli_id', $konteks['pembeli'])->count();
        $stok = Produk::query()->findOrFail($konteks['produk'])->stok;
        $pertama = count(array_filter(
            $hasil,
            fn (string $h) => str_starts_with($h, '201 pertama'),
        ));
        $kode = array_unique(array_map(fn (string $h) => substr($h, -6), $hasil));

        $pelanggaran = [];
        if ($checkout !== 1) {
            $pelanggaran[] = "Lahir {$checkout} checkout dari satu Idempotency-Key, seharusnya 1.";
        }
        if ($pertama !== 1) {
            $pelanggaran[] = "{$pertama} proses merasa menjadi yang pertama, seharusnya tepat 1.";
        }
        if (count($kode) !== 1) {
            $pelanggaran[] = 'Proses yang berbeda menerima jawaban yang berbeda.';
        }
        if ($stok !== 48) {
            $pelanggaran[] = 'Stok berkurang '.(50 - $stok).', padahal keranjang hanya berisi 2.';
        }

        return $pelanggaran;
    }
}
