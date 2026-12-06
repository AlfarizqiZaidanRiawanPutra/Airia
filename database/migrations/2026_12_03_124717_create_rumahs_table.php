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
        Schema::create('rumahs', function (Blueprint $table) {
            $table->id();
    $table->foreignId('wilayah_id')->constrained('wilayahs');
    $table->foreignId('user_id')->constrained('users');
    $table->string('alamat');
    $table->boolean('rentan')->default(false);
    $table->string('keterangan_rentan')->nullable();
    $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rumahs');
    }
};
