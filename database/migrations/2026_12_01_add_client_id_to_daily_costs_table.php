<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_costs', function (Blueprint $table) {
            $table->foreignId('client_id')
                ->nullable()
                ->after('no_plat')
                ->constrained()
                ->nullOnDelete()
                ->index();
        });
    }

    public function down(): void
    {
        Schema::table('daily_costs', function (Blueprint $table) {
            $table->dropForeign(['client_id']);
            $table->dropColumn('client_id');
        });
    }
};
