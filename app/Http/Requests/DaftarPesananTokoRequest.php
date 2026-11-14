<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Pesanan\StatusPesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class DaftarPesananTokoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dijaga middleware izin:pesanan.proses
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(StatusPesanan::class)],
        ];
    }
}
