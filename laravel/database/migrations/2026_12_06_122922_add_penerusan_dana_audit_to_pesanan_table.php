<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->foreignId('dana_diteruskan_oleh')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamp('dana_diteruskan_pada')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dana_diteruskan_oleh');
            $table->dropColumn('dana_diteruskan_pada');
        });
    }
};
