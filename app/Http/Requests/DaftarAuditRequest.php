<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class DaftarAuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Izin audit.lihat sudah dijaga middleware pada rute.
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'peristiwa' => ['sometimes', 'string', 'max:100'],
            'sasaran' => ['sometimes', 'string', 'max:191'],
            'pelaku_id' => ['sometimes', 'integer', 'min:1'],
            'halaman' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
