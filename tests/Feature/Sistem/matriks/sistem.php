<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Matriks otorisasi domain Sistem: log audit (LP-17).
| Kunci: "METODE alamat". Nilai: daftar peran yang boleh.
|--------------------------------------------------------------------------
*/
return [
    // Hanya auditor yang membaca log audit. Staf keuangan dan admin ditolak, dan tidak ada pintu tulis.
    'GET api/v1/audit' => ['auditor'],
    'GET api/v1/audit/rantai' => ['auditor'],
];
