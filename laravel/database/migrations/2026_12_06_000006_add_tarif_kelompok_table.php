<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelompok_tani', function (Blueprint $table) {
            $table->unsignedBigInteger('ongkir_manual')->default(0)->after('alamat_titik_kumpul');
        });
    }

    public function down(): void
    {
        Schema::table('kelompok_tani', function (Blueprint $table) {
            $table->dropColumn('ongkir_manual');
        });
    }
};
