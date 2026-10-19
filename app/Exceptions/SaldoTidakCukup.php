<?php

declare(strict_types=1);

namespace App\Exceptions;

final class SaldoTidakCukup extends GalatDomain
{
    public function __construct(string $kode, int $tersedia, int $diminta)
    {
        parent::__construct(
            'LP-13',
            "Saldo {$kode} tidak mencukupi.",
            409,
            ['tersedia' => $tersedia, 'diminta' => $diminta]
        );
    }
}
