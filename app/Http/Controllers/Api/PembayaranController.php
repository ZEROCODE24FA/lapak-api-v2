<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PembayaranResource;
use App\Models\Checkout;
use App\Services\LayananPembayaran;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class PembayaranController extends Controller
{
    public function __invoke(Checkout $checkout, LayananPembayaran $layanan): JsonResponse
    {
        $pembayaran = $layanan->buat($checkout);

        return PembayaranResource::make($pembayaran)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
