<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The original schema kept a non-null "item_name" column that is no longer
     * used by the application. It blocked every new report insert. This
     * migration relaxes the legacy columns without destroying any data.
     */
    public function up(): void
    {
        if (! Schema::hasTable('reports')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            if (Schema::hasColumn('reports', 'item_name')) {
                DB::statement('ALTER TABLE reports MODIFY item_name VARCHAR(255) NULL');
            }
            if (Schema::hasColumn('reports', 'item_photo')) {
                DB::statement('ALTER TABLE reports MODIFY item_photo VARCHAR(255) NULL');
            }
        }

        if (Schema::hasColumn('reports', 'item_name')) {
            DB::table('reports')
                ->whereNull('item_name')
                ->update(['item_name' => DB::raw('title')]);
        }
    }

    public function down(): void
    {
        // Non destructive migration.
    }
};
