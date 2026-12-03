<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Insert menu if it doesn't exist (safe for production)
        $exists = DB::table('navigation_menus')
            ->where('name', 'Statistik Client')
            ->exists();

        if (!$exists) {
            DB::statement("
                INSERT INTO navigation_menus (name, route, icon, sort_order, is_active, parent_id, created_at, updated_at)
                VALUES ('Statistik Client', '/clients/statistik', 'BarChart3', 10, 1, NULL, NOW(), NOW())
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('navigation_menus')
            ->where('name', 'Statistik Client')
            ->delete();
    }
};
