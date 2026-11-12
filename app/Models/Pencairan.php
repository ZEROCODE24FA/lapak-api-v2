<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StatusPencairan;
use Database\Factories\PencairanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pencairan extends Model
{
    /** @use HasFactory<PencairanFactory> */
    use HasFactory;

    protected $table = 'pencairan';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'jumlah_rupiah' => 'integer',
            'status' => StatusPencairan::class,
            'diputuskan_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<Pengguna, $this> */
    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengaju_id');
    }

    /** @return BelongsTo<Pengguna, $this> */
    public function diputuskanOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diputuskan_oleh');
    }
}
