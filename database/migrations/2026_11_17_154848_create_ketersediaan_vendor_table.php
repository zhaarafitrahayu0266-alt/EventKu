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
        Schema::create('ketersediaan_vendor', function (Blueprint $table) {
    $table->id('id_ketersediaan');
    $table->unsignedBigInteger('id_vendor');
    $table->date('tanggal');
    $table->string('status', 20)->default('tersedia');
    $table->timestamps();

    $table->unique(['id_vendor', 'tanggal']);
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ketersediaan_vendor');
    }
};
