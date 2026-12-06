<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keranjang_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('produk_id')->constrained('produk')->cascadeOnDelete();
            $table->unsignedInteger('jumlah');
            $table->timestamps();
            $table->unique(['user_id', 'produk_id']);
        });

        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('kelompok_tani_id')->constrained('kelompok_tani')->restrictOnDelete();
            $table->unsignedBigInteger('total');
            $table->string('metode_pengiriman');
            $table->unsignedBigInteger('ongkir')->default(0);
            $table->text('alamat_kirim')->nullable();
            $table->string('status')->default('menunggu_pembayaran');
            $table->timestamps();
        });

        Schema::create('pesanan_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->foreignId('produk_id')->constrained('produk')->restrictOnDelete();
            $table->unsignedInteger('jumlah');
            $table->unsignedBigInteger('harga_satuan');
            $table->unsignedBigInteger('harga_pasar_snapshot')->nullable();
            $table->timestamps();
        });

        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->string('gateway')->default('midtrans');
            $table->string('referensi')->nullable();
            $table->string('status')->default('menunggu');
            $table->json('payload')->nullable();
            $table->timestamp('dibayar_pada')->nullable();
            $table->timestamps();
            $table->unique('pesanan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('pesanan_item');
        Schema::dropIfExists('pesanan');
        Schema::dropIfExists('keranjang_item');
    }
};
