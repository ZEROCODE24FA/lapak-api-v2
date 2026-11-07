<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Pembayaran;
use App\Services\TandaTanganGateway;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class SimulasiBayar extends Command
{
    protected $signature = 'lapak:simulasi-bayar {kode_pembayaran}';

    protected $description = 'Simulasi gerbang pembayaran mengirim webhook lunas.';

    public function handle(TandaTanganGateway $tandaTangan): int
    {
        $kode = $this->argument('kode_pembayaran');
        $pembayaran = Pembayaran::where('kode', $kode)->firstOrFail();

        $badan = json_encode([
            'id_peristiwa' => 'EVT-'.Str::random(20),
            'kode_pembayaran' => $kode,
            'jumlah_rupiah' => $pembayaran->jumlah_rupiah,
        ]);

        $header = $tandaTangan->buat($badan);
        $url = url('/api/v1/webhook/pembayaran');

        $this->info("Mengirim POST {$url}");

        $respons = Http::withHeaders([TandaTanganGateway::HEADER => $header])
            ->withBody($badan, 'application/json')
            ->post($url);

        if ($respons->successful()) {
            $this->info('Berhasil: '.$respons->body());

            return self::SUCCESS;
        }

        $this->error('Gagal: '.$respons->status().' '.$respons->body());

        return self::FAILURE;
    }
}
