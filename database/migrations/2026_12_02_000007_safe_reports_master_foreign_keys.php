<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Skema lama membuat category_id/location_id dengan CASCADE.
     * Akibatnya menghapus satu kategori/lokasi ikut menghapus semua laporannya.
     * Migrasi ini mengubahnya menjadi nullable + nullOnDelete agar laporan tetap aman.
     */
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropForeign(['location_id']);
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->change();
            $table->foreignId('location_id')->nullable()->change();
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->foreign('category_id')->references('id')->on('categories')->nullOnDelete();
            $table->foreign('location_id')->references('id')->on('locations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropForeign(['location_id']);
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->foreign('category_id')->references('id')->on('categories')->cascadeOnDelete();
            $table->foreign('location_id')->references('id')->on('locations')->cascadeOnDelete();
        });
    }
};
