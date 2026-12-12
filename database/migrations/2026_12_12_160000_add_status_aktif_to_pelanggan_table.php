<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dijaga supaya aman kalau kolom ini sudah dibuat orang lain
        if (Schema::hasColumn('pelanggan', 'status_aktif')) {
            return;
        }

        Schema::table('pelanggan', function (Blueprint $table) {
            $table->boolean('status_aktif')->default(true)->after('status_verifikasi');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('pelanggan', 'status_aktif')) {
            Schema::table('pelanggan', function (Blueprint $table) {
                $table->dropColumn('status_aktif');
            });
        }
    }
};