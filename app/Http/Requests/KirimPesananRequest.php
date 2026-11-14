<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class KirimPesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dijaga middleware izin:pesanan.proses
    }

    /** Uji menuntut ' jne-00012345 ' tersimpan sebagai 'JNE-00012345'. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nomor_resi'))) {
            $this->merge(['nomor_resi' => strtoupper(trim($this->input('nomor_resi')))]);
        }
    }

    public function rules(): array
    {
        return [
            'nomor_resi' => ['required', 'string', 'min:6', 'max:40', 'regex:/^[A-Z0-9-]+$/'],
        ];
    }
}
