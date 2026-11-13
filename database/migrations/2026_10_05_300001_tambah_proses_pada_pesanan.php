<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->timestamp('dikemas_pada')->nullable();
            $table->timestamp('dikirim_pada')->nullable();
            $table->string('nomor_resi', 64)->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->string('dibatalkan_oleh', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn([
                'dikemas_pada', 'dikirim_pada', 'nomor_resi', 'selesai_pada', 'dibatalkan_oleh',
            ]);
        });
    }
};
