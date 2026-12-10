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
        Schema::create('tugas_antars', function (Blueprint $table) {
    $table->id();
    $table->foreignId('permintaan_id')->constrained('permintaans');
    $table->foreignId('kurir_id')->constrained('users');
    $table->unsignedBigInteger('next_id')->nullable();
    $table->unsignedBigInteger('prev_id')->nullable();
    $table->string('batch_kode')->nullable()->index();
    $table->unsignedInteger('jarak_m')->nullable();
    $table->json('jalur_json')->nullable();
    $table->enum('status', ['ditugaskan', 'diantar', 'selesai'])->default('ditugaskan');
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tugas_antars');
    }
};
