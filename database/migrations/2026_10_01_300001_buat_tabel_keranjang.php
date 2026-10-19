<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Membuat tabel keranjang utama
        Schema::create('keranjang', function (Blueprint $tabel) {
            $tabel->id();
            // Satu keranjang aktif per pengguna.
            $tabel->foreignId('pengguna_id')->unique()->constrained('pengguna')->cascadeOnDelete();
            $tabel->timestamps();
        });

        // Membuat tabel detail/butir keranjang
        Schema::create('butir_keranjang', function (Blueprint $tabel) {
            $tabel->id();
            $tabel->foreignId('keranjang_id')->constrained('keranjang')->cascadeOnDelete();
            $tabel->foreignId('produk_id')->constrained('produk')->restrictOnDelete();
            $tabel->unsignedInteger('kuantitas');
            $tabel->timestamps();

            // Produk yang sama tidak boleh menjadi dua baris; kuantitasnya yang bertambah.
            $tabel->unique(['keranjang_id', 'produk_id']);
        });
    }

    public function down(): void
    {
        // Menghapus tabel butir terlebih dahulu karena bergantung pada tabel keranjang
        Schema::dropIfExists('butir_keranjang');
        Schema::dropIfExists('keranjang');
    }
};
