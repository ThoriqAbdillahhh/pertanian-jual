<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('komoditas', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('satuan', 20);
            $table->string('kode_sumber_harga')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique('nama');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('komoditas');
    }
};
