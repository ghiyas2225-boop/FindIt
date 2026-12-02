
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();

            $table->string('item_name');
            $table->string('item_color')->nullable();
            $table->string('item_brand')->nullable();
            $table->string('item_condition')->nullable();
            $table->string('item_photo')->nullable();

            $table->enum('type', ['hilang', 'ditemukan']);
            $table->text('description')->nullable();
            $table->string('contact')->nullable();

            $table->enum('status', ['pending', 'published', 'returned', 'rejected'])->default('pending');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
