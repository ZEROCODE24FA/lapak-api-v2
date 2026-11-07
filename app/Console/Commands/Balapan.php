<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Balapan\SkenarioBalapan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;

final class Balapan extends Command
{
    protected $signature = 'lapak:balapan {skenario?} {--semua} {--proses=}';

    protected $description = 'Menjalankan skenario uji balapan serentak';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('lapak:balapan menolak berjalan pada lingkungan produksi.');

            return self::FAILURE;
        }

        // SQLite tidak mengenal kunci baris dan hanya mengizinkan satu penulis: balapan di sana
        // tidak pernah terjadi, sehingga hasil LULUS tidak berarti apa-apa.
        if (DB::connection()->getDriverName() === 'sqlite') {
            $this->error('lapak:balapan menolak SQLite. Jalankan pada MySQL.');

            return self::FAILURE;
        }

        if ($this->option('semua')) {
            return $this->jalankanSemua();
        }

        $nama = (string) $this->argument('skenario');

        if ($nama === '') {
            $this->error('Sebutkan nama skenario, atau pakai --semua.');

            return self::FAILURE;
        }

        return $this->jalankan($nama) ? self::SUCCESS : self::FAILURE;
    }

    /** @return list<string> nama setiap skenario di app/Balapan, huruf kecil bertanda hubung */
    public static function semua(): array
    {
        $nama = [];

        foreach (glob(app_path('Balapan/*.php')) ?: [] as $berkas) {
            $kelas = 'App\\Balapan\\'.basename($berkas, '.php');

            // class_exists() bernilai false untuk antarmuka dan trait, jadi keduanya terlewati.
            if (class_exists($kelas)
                && is_subclass_of($kelas, SkenarioBalapan::class)
                && (new \ReflectionClass($kelas))->isInstantiable()) {
                $nama[] = Str::kebab(basename($berkas, '.php'));
            }
        }

        sort($nama);

        return $nama;
    }

    private function jalankanSemua(): int
    {
        if ($this->option('proses')) {
            $this->error('--proses hanya berlaku untuk satu skenario.');

            return self::FAILURE;
        }

        $gagal = [];

        foreach (self::semua() as $nama) {
            // Satu skenario yang rusak tidak boleh menyembunyikan hasil skenario lainnya.
            try {
                $lulus = $this->jalankan($nama);
            } catch (Throwable $galat) {
                $this->error("{$nama}: GALAT ".$galat->getMessage());
                $lulus = false;
            }

            if (! $lulus) {
                $gagal[] = $nama;
            }
        }

        $this->newLine();

        if ($gagal === []) {
            $this->info('Seluruh skenario lulus.');

            return self::SUCCESS;
        }

        $this->error('Skenario yang melanggar aturan: '.implode(', ', $gagal));

        return self::FAILURE;
    }

    public static function muat(string $nama): SkenarioBalapan
    {
        $kelas = 'App\\Balapan\\'.Str::studly($nama);

        if (! class_exists($kelas)) {
            throw new \InvalidArgumentException("Skenario [{$nama}] tidak ditemukan.");
        }

        return app($kelas);
    }

    private function jalankan(string $nama): bool
    {
        $skenario = self::muat($nama);
        $jumlah = (int) ($this->option('proses') ?: $skenario->proses());

        $this->newLine();
        $this->line("<options=bold>{$nama}</>: [{$skenario->keterangan()}]");

        $konteks = $skenario->siapkan();

        // Setiap anak perlu waktu untuk menyalakan Laravel. Semuanya menunggu sampai detik ini,
        // lalu berangkat bersama. Tanpa garis mulai, anak pertama sudah selesai sebelum
        // anak terakhir lahir, dan tidak ada yang berlomba.
        $konteks['mulai'] = microtime(true) + max(2.0, $jumlah * 0.3);
        $muatan = base64_encode(json_encode($konteks, JSON_THROW_ON_ERROR));

        $anak = [];
        for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
            $proses = new Process(
                [PHP_BINARY, 'artisan', 'lapak:balapan-anak', $nama, (string) $nomor, $muatan],
                base_path(),
            );
            $proses->setTimeout(120);
            $proses->start();
            $anak[] = $proses;
        }

        $hasil = [];
        foreach ($anak as $proses) {
            $proses->wait();
            $keluaran = trim($proses->getOutput());
            $hasil[] = $keluaran !== ''
                ? $keluaran
                : 'GALAT '.Str::limit(trim($proses->getErrorOutput()), 90);
        }

        $rekap = array_count_values($hasil);
        ksort($rekap);
        $this->table(
            ['Hasil', 'Jumlah proses'],
            array_map(null, array_keys($rekap), array_values($rekap)),
        );

        $pelanggaran = $skenario->periksa($konteks, $hasil);

        foreach ($pelanggaran as $pesan) {
            $this->error('PELANGGARAN: '.$pesan);
        }

        if ($pelanggaran === []) {
            $this->info("LULUS: {$jumlah} proses serentak, tidak ada aturan yang dilanggar.");
        }

        return $pelanggaran === [];
    }
}
