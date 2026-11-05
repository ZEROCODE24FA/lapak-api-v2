<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\StatusPembayaran;
use App\Models\Checkout;
use App\Models\Pembayaran;
use Illuminate\Support\Str;

final class LayananPembayaran
{
    public function buat(Checkout $checkout): Pembayaran
    {
        $pembayaran = new Pembayaran;
        $pembayaran->forceFill([
            'checkout_id' => $checkout->id,
            'kode' => 'BYR-'.Str::ulid(),
            'jumlah_rupiah' => $checkout->total_rupiah,
            'status' => StatusPembayaran::Menunggu,
            'batas_bayar_pada' => now()->addHours(config('lapak.batas_bayar_jam')),
        ])->save();

        return $pembayaran;
    }

    public function untuk(Checkout $checkout): Pembayaran
    {
        return Pembayaran::query()->where('checkout_id', $checkout->id)->firstOrFail();
    }

    public function tandaiKedaluwarsa(Checkout $checkout): bool
    {
        $pembayaran = Pembayaran::query()
            ->where('checkout_id', $checkout->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($pembayaran->status !== StatusPembayaran::Menunggu || $pembayaran->batas_bayar_pada->isFuture()) {
            return false;
        }

        $pembayaran->forceFill(['status' => StatusPembayaran::Kedaluwarsa])->save();

        return true;
    }
}
