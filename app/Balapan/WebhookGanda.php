<?php

declare(strict_types=1);

namespace App\Balapan;

use App\Domain\Pesanan\StatusPesanan;
use App\Enums\JenisDompet;
use App\Enums\StatusPembayaran;
use App\Models\Checkout;
use App\Models\MutasiSaldo;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\BukuBesar;
use App\Services\TandaTanganGateway;
use Illuminate\Support\Str;

final class WebhookGanda implements SkenarioBalapan
{
    use PanggilHttp;

    private const TAGIHAN = 489500;

    public function keterangan(): string
    {
        return 'Webhook kembar tiba bersamaan; dana masuk escrow satu kali.';
    }

    public function siapkan(): array
    {
        $checkout = Checkout::factory()->create(['total_rupiah' => self::TAGIHAN]);
        
        $p1 = Pesanan::factory()->make();
        $p1->forceFill([
            'nomor' => 'PSN-1', 
            'total_rupiah' => 200000, 
            'status' => StatusPesanan::MenungguPembayaran
        ]);
        
        $p2 = Pesanan::factory()->make();
        $p2->forceFill([
            'nomor' => 'PSN-2', 
            'total_rupiah' => 289500, 
            'status' => StatusPesanan::MenungguPembayaran
        ]);
        
        $checkout->pesanan()->saveMany([$p1, $p2]);

        $pembayaran = app(\App\Services\LayananPembayaran::class)->buat($checkout);

        $badan = json_encode([
            'id_peristiwa' => 'EVT-'.Str::random(10),
            'kode_pembayaran' => $pembayaran->kode,
            'jumlah_rupiah' => self::TAGIHAN,
        ]);

        return [
            'checkout' => $checkout->id,
            'escrow_awal' => app(BukuBesar::class)->dompetSistem(JenisDompet::Escrow)->saldo_rupiah,
            'badan' => $badan,
            'tanda' => app(TandaTanganGateway::class)->buat($badan),
        ];
    }

    public function proses(): int
    {
        return 2;
    }

    public function jalankan(array $konteks, int $nomor): string
    {
        [$status, $json] = $this->panggil(
            'POST',
            '/api/v1/webhook/pembayaran',
            json_decode($konteks['badan'], true),
            [TandaTanganGateway::HEADER => $konteks['tanda']],
        );

        return $status === 200 ? "200 {$json['data']['hasil']}" : $this->ringkas($status, $json);
    }

    public function periksa(array $konteks, array $hasil): array
    {
        $checkout = Checkout::query()->findOrFail($konteks['checkout']);
        $escrow = app(BukuBesar::class)->dompetSistem(JenisDompet::Escrow)->saldo_rupiah;
        $masuk = $escrow - $konteks['escrow_awal'];
        $nomor = $checkout->pesanan()->pluck('nomor');
        $mutasi = MutasiSaldo::query()->whereIn('rujukan', $nomor)->count();
        $melunasi = count(array_filter($hasil, fn (string $h) => $h === '200 dilunasi'));

        $pelanggaran = [];

        if ($melunasi !== 1) {
            $pelanggaran[] = "{$melunasi} kabar dianggap melunasi, seharusnya tepat 1.";
        }
        if ($masuk !== self::TAGIHAN) {
            $pelanggaran[] = "Escrow bertambah {$masuk}, padahal tagihannya ".self::TAGIHAN.'.';
        }
        if ($mutasi !== 4) {
            $pelanggaran[] = "Tercatat {$mutasi} baris mutasi untuk dua pesanan, seharusnya 4.";
        }
        if ($checkout->pesanan()->where('status', StatusPesanan::Dibayar)->count() !== 2) {
            $pelanggaran[] = 'Tidak semua pesanan berstatus dibayar.';
        }

        $tagihan = Pembayaran::query()->where('checkout_id', $checkout->id)->sole();
        if ($tagihan->status !== StatusPembayaran::Lunas) {
            $pelanggaran[] = 'Tagihan tidak berstatus lunas.';
        }

        return $pelanggaran;
    }
}