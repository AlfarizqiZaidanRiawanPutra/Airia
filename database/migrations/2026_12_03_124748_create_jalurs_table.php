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
        Schema::create('jalurs', function (Blueprint $table) {
            $table->id();
    $table->foreignId('dari_id')->constrained('titiks')->cascadeOnDelete();
    $table->foreignId('ke_id')->constrained('titiks')->cascadeOnDelete();
    $table->unsignedInteger('jarak_m');
    $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jalurs');
    }
};
