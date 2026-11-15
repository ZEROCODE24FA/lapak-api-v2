<?php

declare(strict_types=1);

namespace App\Balapan;

use App\Domain\Pesanan\PelakuPesanan;
use App\Domain\Pesanan\StatusPesanan;
use App\Enums\JenisDompet;
use App\Enums\JenisMutasi;
use App\Exceptions\TransisiPesananTidakSah;
use App\Models\MutasiSaldo;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Services\LayananPesanan;

/**
 * Pembeli membatalkan tepat ketika penjual mengirim pesanan yang sama (LP-10).
 * Aturannya: tepat satu yang menang. Pesanan berakhir dibatalkan dengan stok dan uang kembali,
 * atau dikirim dengan resi dan uang tetap ditahan. Tidak ada keadaan ketiga.
 */
final class BatalLawanKirim implements SkenarioBalapan
{
    use SiapkanPesanan;

    private const STOK_AWAL = 4;

    public function __construct(private readonly LayananPesanan $layanan) {}

    public function keterangan(): string
    {
        return 'Pembeli membatalkan tepat saat penjual mengirim: tepat satu yang menang';
    }

    public function proses(): int
    {
        return 8;
    }

    public function siapkan(): array
    {
        ['pembeli' => $pembeli, 'toko' => $toko] = $this->siapkanPihak();

        // Satu pesanan (dan satu produk) untuk setiap pasang proses: pembeli lawan penjual.
        $pesanan = [];
        foreach (range(1, intdiv($this->proses(), 2)) as $ke) {
            $pesanan[] = $this->siapkanPesananDikemas($pembeli, $toko, self::STOK_AWAL)->id;
        }

        return [
            'pesanan' => $pesanan,
            'pembeli' => $pembeli->id,
            'escrow_awal' => $this->saldoSistem(JenisDompet::Escrow),
        ];
    }

    public function jalankan(array $konteks, int $nomor): string
    {
        // Proses 1 dan 2 berebut pesanan pertama, 3 dan 4 pesanan kedua, dan seterusnya.
        $pesanan = Pesanan::query()->findOrFail($konteks['pesanan'][intdiv($nomor + 1, 2) - 1]);

        if ($nomor % 2 === 1) {
            try {
                $pembeli = Pengguna::query()->findOrFail($konteks['pembeli']);
                $this->layanan->batalkan($pesanan, PelakuPesanan::Pembeli, $pembeli, 'Uji balapan');
            } catch (TransisiPesananTidakSah) {
                return 'pembeli: 409 LP-10';
            }

            return 'pembeli: batal';
        }

        try {
            $this->layanan->kirim($pesanan, 'JNE-BALAPAN-'.$pesanan->id);
        } catch (TransisiPesananTidakSah) {
            return 'penjual: 409 LP-10';
        }

        return 'penjual: kirim';
    }

    public function periksa(array $konteks, array $hasil): array
    {
        $pelanggaran = [];
        $kembali = 0;

        foreach (Pesanan::query()->with('butir')->findMany($konteks['pesanan']) as $pesanan) {
            $stok = Produk::query()->findOrFail($pesanan->butir[0]->produk_id)->stok;
            $refund = MutasiSaldo::query()
                ->where('rujukan', $pesanan->nomor)
                ->where('jenis', JenisMutasi::Pengembalian)
                ->count();

            $sah = match ($pesanan->status) {
                // Batal: stok kembali, uang kembali (sepasang mutasi), dan tidak ada resi.
                StatusPesanan::Dibatalkan => $stok === self::STOK_AWAL + 2
                    && $refund === 2 && $pesanan->nomor_resi === null,
                // Dikirim: stok tetap, uang tetap ditahan, dan resinya tercatat.
                StatusPesanan::Dikirim => $stok === self::STOK_AWAL
                    && $refund === 0 && $pesanan->nomor_resi !== null,
                default => false,
            };

            if (! $sah) {
                $pelanggaran[] = "Pesanan {$pesanan->nomor} berakhir {$pesanan->status->value} "
                    ."dengan stok {$stok}, {$refund} baris pengembalian, "
                    .'resi '.($pesanan->nomor_resi ?? 'kosong').'.';
            }

            $kembali += $pesanan->status === StatusPesanan::Dibatalkan ? 382_000 : 0;
        }

        $menang = count(array_filter($hasil, fn (string $h) => ! str_contains($h, '409')));
        if ($menang !== count($konteks['pesanan'])) {
            $pelanggaran[] = "{$menang} tindakan berhasil untuk "
                .count($konteks['pesanan']).' pesanan, seharusnya satu per pesanan.';
        }

        $keluar = $konteks['escrow_awal'] - $this->saldoSistem(JenisDompet::Escrow);
        if ($keluar !== $kembali) {
            $pelanggaran[] = "Escrow berkurang {$keluar}, padahal yang dikembalikan {$kembali}.";
        }

        return $pelanggaran;
    }
}
