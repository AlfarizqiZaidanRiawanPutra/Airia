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
        Schema::create('permintaans', function (Blueprint $table) {
    $table->id();
    $table->foreignId('galon_id')->constrained('galons');
    $table->unsignedTinyInteger('prioritas')->default(1);
    $table->string('alasan_prioritas')->nullable();
    $table->enum('status', ['menunggu', 'ditugaskan', 'selesai', 'dibatalkan'])->default('menunggu');
    $table->timestamp('waktu_masuk')->useCurrent();
    $table->timestamp('waktu_selesai')->nullable();
    $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permintaans');
    }
};
