
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('handover_transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('claim_id')->unique()->constrained('claims')->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();

            $table->string('receiver_name');
            $table->dateTime('handover_date');
            $table->string('proof_image')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handover_transactions');
    }
};
