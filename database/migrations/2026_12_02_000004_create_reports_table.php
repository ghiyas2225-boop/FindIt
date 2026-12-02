<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reports')) {
            Schema::create('reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('type');                       // lost | found
                $table->string('title');
                $table->text('description')->nullable();
                $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
                $table->date('event_date');
                $table->string('photo')->nullable();
                $table->string('contact')->nullable();
                $table->string('status')->default('pending'); // pending | approved | rejected | resolved
                $table->text('admin_note')->nullable();
                $table->timestamps();

                $table->index(['status', 'type']);
            });

            return;
        }

        Schema::table('reports', function (Blueprint $table) {
            if (! Schema::hasColumn('reports', 'title')) {
                $table->string('title')->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('reports', 'photo')) {
                $table->string('photo')->nullable()->after('description');
            }
            if (! Schema::hasColumn('reports', 'event_date')) {
                $table->date('event_date')->nullable()->after('location_id');
            }
            if (! Schema::hasColumn('reports', 'admin_note')) {
                $table->text('admin_note')->nullable()->after('status');
            }
        });

        $driver = Schema::getConnection()->getDriverName();

        // Normalize column types first (legacy enums block value mapping).
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE reports MODIFY type VARCHAR(20) NOT NULL');
            DB::statement("ALTER TABLE reports MODIFY status VARCHAR(20) NOT NULL DEFAULT 'pending'");
        } else {
            Schema::table('reports', function (Blueprint $table) {
                $table->string('type', 20)->change();
                $table->string('status', 20)->default('pending')->change();
            });
        }

        // Map legacy columns/data to the new design.
        if (Schema::hasColumn('reports', 'item_name')) {
            DB::table('reports')->whereNull('title')->update([
                'title' => DB::raw("COALESCE(item_name, 'Laporan tanpa judul')"),
            ]);
        }

        if (Schema::hasColumn('reports', 'item_photo')) {
            DB::table('reports')->whereNull('photo')->whereNotNull('item_photo')->update([
                'photo' => DB::raw('item_photo'),
            ]);
        }

        DB::table('reports')->whereNull('event_date')->update([
            'event_date' => DB::raw('DATE(created_at)'),
        ]);

        DB::table('reports')->where('type', 'hilang')->update(['type' => 'lost']);
        DB::table('reports')->where('type', 'ditemukan')->update(['type' => 'found']);

        DB::table('reports')->where('status', 'published')->update(['status' => 'approved']);
        DB::table('reports')->where('status', 'returned')->update(['status' => 'resolved']);

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE reports MODIFY title VARCHAR(255) NOT NULL');
            DB::statement('ALTER TABLE reports MODIFY event_date DATE NOT NULL');
        }

        Schema::table('reports', function (Blueprint $table) {
            if (! Schema::hasColumn('reports', 'status_type_index_added')) {
                // index name guard handled below
            }
        });

        // Add index if missing (MySQL-safe).
        $indexExists = false;
        if ($driver === 'mysql') {
            $indexExists = collect(DB::select("SHOW INDEX FROM reports WHERE Key_name = 'reports_status_type_index'"))->isNotEmpty();
        }
        if (! $indexExists) {
            try {
                Schema::table('reports', function (Blueprint $table) {
                    $table->index(['status', 'type']);
                });
            } catch (Throwable $e) {
                // ignore if already exists / unsupported
            }
        }
    }

    public function down(): void
    {
        // Non-destructive: reshaping migration.
    }
};
