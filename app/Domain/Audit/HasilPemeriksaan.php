<?php

declare(strict_types=1);

namespace App\Domain\Audit;

/**
 * REKONSTRUKSI: PDF hanya memakai kelas ini (new HasilPemeriksaan($jumlah, $hash, $temuan),
 * ->utuh(), ->jangkar(), ->temuan, ->jumlah) tanpa mencetak isinya.
 */
final class HasilPemeriksaan
{
    /**
     * @param  list<string>  $temuan
     */
    public function __construct(
        public readonly int $jumlah,
        public readonly string $hashTerakhir,
        public readonly array $temuan,
    ) {}

    public function utuh(): bool
    {
        return $this->temuan === [];
    }

    /** Bentuk "jumlah:hash", cocok dengan POLA_JANGKAR pada PemeriksaRantaiAudit. */
    public function jangkar(): string
    {
        return "{$this->jumlah}:{$this->hashTerakhir}";
    }
}
