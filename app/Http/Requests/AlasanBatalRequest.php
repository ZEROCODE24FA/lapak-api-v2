<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Alasan pembatalan pesanan atau checkout. BERKAS INI TIDAK ADA di modul maupun di main:
 * ini rekonstruksi dari pemakaiannya (LayananPesanan::batalkan menerima string non-null,
 * dan contoh curl modul mengirim {"alasan": "..."}).
 */
final class AlasanBatalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // izin dijaga middleware pada rute
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('alasan'))) {
            $this->merge(['alasan' => trim($this->input('alasan'))]);
        }
    }

    public function rules(): array
    {
        return [
            'alasan' => ['required', 'string', 'max:120'], // kolom alasan_batal: string(120)
        ];
    }

    public function alasan(): string
    {
        return (string) $this->validated('alasan');
    }
}
