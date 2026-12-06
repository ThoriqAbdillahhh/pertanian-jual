<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelompok_tani', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama');
            $table->string('wilayah');
            $table->text('alamat_titik_kumpul');
            $table->string('status_verifikasi')->default('menunggu');
            $table->text('dokumen_verifikasi')->nullable();
            $table->text('catatan_admin')->nullable();
            $table->timestamps();

            $table->index(['status_verifikasi', 'wilayah']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelompok_tani');
    }
};
