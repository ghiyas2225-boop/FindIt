<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nis_nip', 30)->nullable()->unique();
            $table->enum('role', ['admin', 'guru', 'siswa'])->default('siswa');
            $table->string('class_name', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nis_nip']);
            $table->dropColumn(['nis_nip', 'role', 'class_name']);
        });
    }
};
