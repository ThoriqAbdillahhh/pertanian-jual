<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelompok_tani_id')->constrained('kelompok_tani')->cascadeOnDelete();
            $table->foreignId('komoditas_id')->constrained('komoditas')->restrictOnDelete();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->text('spesifikasi_panen')->nullable();
            $table->string('foto')->nullable();
            $table->unsignedBigInteger('harga_petani');
            $table->unsignedInteger('stok');
            $table->string('status')->default('aktif');
            $table->date('tanggal_panen')->nullable();
            $table->timestamps();

            $table->index(['status', 'komoditas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk');
    }
};
