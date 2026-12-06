<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('harga_pasar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('komoditas_id')->constrained('komoditas')->cascadeOnDelete();
            $table->date('tanggal');
            $table->unsignedBigInteger('harga');
            $table->string('wilayah');
            $table->string('sumber');
            $table->timestamps();

            $table->unique(['komoditas_id', 'tanggal', 'wilayah', 'sumber'], 'harga_pasar_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('harga_pasar');
    }
};
