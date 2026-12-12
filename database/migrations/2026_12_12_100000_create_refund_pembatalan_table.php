<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_pembatalan', function (Blueprint $t) {
            $t->id('id_refund');
            $t->unsignedBigInteger('id_sub_pesanan')->unique();
            $t->unsignedBigInteger('id_pesanan_induk')->nullable();
            $t->unsignedBigInteger('id_vendor');
            $t->decimal('nominal_refund', 12, 2)->nullable();
            $t->string('status', 30)->default('menunggu_refund');
            $t->string('alasan', 255);
            $t->dateTime('dibuat_pada')->useCurrent();
            $t->dateTime('diproses_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_pembatalan');
    }
};