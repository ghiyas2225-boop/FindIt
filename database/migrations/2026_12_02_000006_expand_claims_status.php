<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Claims move through pending -> approved -> completed. The original enum
     * could not store the "completed" state, so we switch it to a string.
     */
    public function up(): void
    {
        if (! Schema::hasTable('claims')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE claims MODIFY status VARCHAR(20) NOT NULL DEFAULT 'pending'");
        } else {
            Schema::table('claims', function ($table) {
                $table->string('status', 20)->default('pending')->change();
            });
        }
    }

    public function down(): void
    {
        // Non destructive migration.
    }
};
