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
        Schema::create('galons', function (Blueprint $table) {
            $table->id();
    $table->foreignId('rumah_id')->constrained('rumahs');
    $table->unsignedTinyInteger('level')->default(100);
    $table->unsignedTinyInteger('ambang')->default(10);
    $table->enum('status', ['aman', 'dalam_antrean'])->default('aman');
    $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('galons');
    }
};
