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
        Schema::create('metrik_pengantarans', function (Blueprint $table) {
    $table->id();
    $table->foreignId('permintaan_id')->unique()->constrained('permintaans');
    $table->foreignId('kurir_id')->nullable()->constrained('users')->nullOnDelete();
    $table->string('batch_kode')->index();
    $table->unsignedInteger('jarak_optimal_m')->default(0);
    $table->unsignedInteger('jarak_tanpa_optimasi_m')->default(0);
    $table->unsignedInteger('waktu_respons_detik')->nullable();
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('metrik_pengantarans');
    }
};
