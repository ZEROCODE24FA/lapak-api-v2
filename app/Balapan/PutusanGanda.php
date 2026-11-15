<?php

declare(strict_types=1);

namespace App\Balapan;

use App\Domain\Uang;
use App\Enums\JenisDompet;
use App\Enums\JenisMutasi;
use App\Enums\StatusPencairan;
use App\Exceptions\GalatDomain;
use App\Models\Pencairan;
use App\Models\Pengguna;
use App\Services\BukuBesar;
use App\Services\LayananPencairan;

final class PutusanGanda implements SkenarioBalapan
{
    private const int JUMLAH = 250_000;

    public function __construct(
        private readonly BukuBesar $buku,
        private readonly LayananPencairan $layanan,
    ) {}

    public function nama(): string
    {
        return 'putusan-ganda';
    }

    public function keterangan(): string
    {
        return 'Enam petugas memutuskan pencairan yang sama: tepat satu putusan berlaku';
    }

    public function proses(): int
    {
        return 6;
    }

    /** @return array<string, mixed> */
    public function siapkan(): array
    {
        $penjual = Pengguna::factory()->penjual()->create();
        $this->buku->pindahkan(
            $this->buku->dompetSistem(JenisDompet::Eksternal),
            $this->buku->dompetPenjual($penjual),
            Uang::dari(self::JUMLAH),
            JenisMutasi::DanaMasuk,
            'BALAPAN-PUTUS-'.uniqid(),
            'Saldo awal balapan putusan ganda',
        );

        $pencairan = $this->layanan->ajukan(
            $penjual,
            Uang::dari(self::JUMLAH),
            'BPD Jateng 3021 0000 12',
        );

        $petugas = [];
        for ($i = 0; $i < 6; $i++) {
            $petugas[] = Pengguna::factory()->keuangan()->create()->id;
        }

        return [
            'pencairan' => $pencairan->id,
            'penjual' => $penjual->id,
            'petugas' => $petugas,
            'tahanan_awal' => $this->buku->dompetSistem(JenisDompet::Pencairan)->saldo_rupiah,
            'eksternal_awal' => $this->buku->dompetSistem(JenisDompet::Eksternal)->saldo_rupiah,
        ];
    }

    /** @param array<string, mixed> $konteks */
    public function jalankan(array $konteks, int $nomor): string
    {
        $pencairan = Pencairan::query()->findOrFail($konteks['pencairan']);
        $petugas = Pengguna::query()->findOrFail($konteks['petugas'][$nomor % 6]);

        try {
            if ($nomor % 2 === 0) {
                $this->layanan->setujui($pencairan, $petugas);

                return 'disetujui';
            }

            $this->layanan->tolak($pencairan, $petugas, 'Ditolak uji konkurensi');

            return 'ditolak';
        } catch (GalatDomain) {
            return '409 LP-16';
        }
    }

    /**
     * @param  array<string, mixed>  $konteks
     * @param  list<string>  $hasil
     * @return list<string>
     */
    public function periksa(array $konteks, array $hasil): array
    {
        $pencairan = Pencairan::query()->findOrFail($konteks['pencairan']);
        $penjual = Pengguna::query()->findOrFail($konteks['penjual']);
        $menang = count(array_filter($hasil, fn (string $h) => $h !== '409 LP-16'));
        $saldoPenjual = $this->buku->dompetPenjual($penjual)->refresh()->saldo_rupiah;
        $tahananAkhir = $this->buku->dompetSistem(JenisDompet::Pencairan)->refresh()->saldo_rupiah;
        $eksternalAkhir = $this->buku->dompetSistem(JenisDompet::Eksternal)->refresh()->saldo_rupiah;

        $pelanggaran = [];
        if ($menang !== 1) {
            $pelanggaran[] = "{$menang} putusan berhasil, seharusnya tepat 1.";
        }
        if ((int) $konteks['tahanan_awal'] - $tahananAkhir !== self::JUMLAH) {
            $pelanggaran[] = 'Saldo dompet pencairan tidak berkurang sesuai jumlah pengajuan.';
        }

        if ($pencairan->status === StatusPencairan::Disetujui) {
            if ($saldoPenjual !== 0) {
                $pelanggaran[] = "Pencairan disetujui tetapi saldo penjual {$saldoPenjual}, seharusnya 0.";
            }
            if ($eksternalAkhir - (int) $konteks['eksternal_awal'] !== self::JUMLAH) {
                $pelanggaran[] = 'Saldo dompet eksternal tidak bertambah setelah persetujuan.';
            }
        } elseif ($pencairan->status === StatusPencairan::Ditolak) {
            if ($saldoPenjual !== self::JUMLAH) {
                $pelanggaran[] = "Pencairan ditolak tetapi saldo penjual {$saldoPenjual}, seharusnya ".self::JUMLAH.'.';
            }
            if ($eksternalAkhir !== (int) $konteks['eksternal_awal']) {
                $pelanggaran[] = 'Saldo dompet eksternal berubah padahal pencairan ditolak.';
            }
        } else {
            $pelanggaran[] = "Status akhir pencairan {$pencairan->status->value}, tidak sah.";
        }

        return $pelanggaran;
    }
}
