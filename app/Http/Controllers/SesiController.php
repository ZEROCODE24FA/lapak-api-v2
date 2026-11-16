<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PeristiwaAudit;
use App\Exceptions\KredensialSalah;
use App\Http\Requests\KonfirmasiSandiRequest;
use App\Http\Resources\PenggunaResource;
use App\Http\Resources\SesiResource;
use App\Models\Sesi;
use App\Services\PemeriksaIzin;
use App\Services\PemeriksaKataSandi;
use App\Services\PencatatAudit;
use App\Services\PenerbitSesi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class SesiController extends Controller
{
    public function __construct(
        private readonly PenerbitSesi $penerbit,
        private readonly PencatatAudit $audit,
    ) {}

    /**
     * GET /saya: siapa saya, apa yang boleh saya lakukan, dan lewat sesi yang mana.
     * Daftar izin dipakai klien untuk memilih menu yang ditampilkan. Keputusan boleh-tidaknya
     * sebuah tindakan tetap diambil server pada setiap permintaan.
     */
    public function saya(Request $request, PemeriksaIzin $izin): JsonResponse
    {
        return $this->sukses([
            'pengguna' => PenggunaResource::make($request->user()->load('peran')),
            'izin' => $izin->daftar($request->user()),
            'sesi' => SesiResource::make(Sesi::dariPermintaan($request)),
        ]);
    }

    /** GET /sesi: seluruh perangkat yang sedang memegang kunci berlaku atas akun ini. */
    public function index(Request $request): JsonResponse
    {
        $sesi = Sesi::query()
            ->berlaku()
            ->where('pengguna_id', $request->user()->id)
            ->orderByDesc('terakhir_dipakai_pada')
            ->orderByDesc('id')
            ->get();

        return $this->sukses(SesiResource::collection($sesi));
    }

    /** POST /keluar: mencabut sesi yang sedang dipakai. Perangkat lain tidak terpengaruh. */
    public function keluar(Request $request): JsonResponse
    {
        $this->cabutBerjejak($request, Sesi::dariPermintaan($request), 'keluar');

        return $this->sukses();
    }

    /**
     * POST /sesi/konfirmasi: membuktikan ulang kata sandi (LP-15).
     */
    public function konfirmasi(KonfirmasiSandiRequest $request, PemeriksaKataSandi $sandi): JsonResponse
    {
        if (! $sandi->cocok($request->user(), $request->validated('kata_sandi'))) {
            throw KredensialSalah::saatKonfirmasi();
        }

        $sesi = Sesi::dariPermintaan($request);
        $this->penerbit->tandaiSegar($sesi);
        $kunciBaru = $this->penerbit->rotasi($sesi);

        return $this->sukses([
            'kunci' => $kunciBaru,
            'sesi' => SesiResource::saatIni($sesi),
        ]);
    }

    /**
     * DELETE /sesi/{pengenal}: mencabut satu perangkat.
     */
    public function destroy(Request $request, string $pengenal): JsonResponse
    {
        $sesi = Sesi::query()
            ->berlaku()
            ->where('pengguna_id', $request->user()->id)
            ->where('pengenal', $pengenal)
            ->firstOrFail();

        $this->cabutBerjejak($request, $sesi, 'perangkat');

        return $this->sukses();
    }

    /**
     * Pencabutan dan jejaknya satu transaksi: sesi yang dicabut tanpa jejak, atau jejak tanpa
     * pencabutan, sama-sama bohong (LP-17).
     */
    private function cabutBerjejak(Request $request, Sesi $sesi, string $cara): void
    {
        $pelaku = $request->user();

        DB::transaction(function () use ($pelaku, $sesi, $cara): void {
            $this->penerbit->cabut($sesi);

            $this->audit->catat(PeristiwaAudit::SesiDicabut, $pelaku, "sesi:{$sesi->pengenal}", [
                'cara' => $cara,
            ]);
        });
    }
}
