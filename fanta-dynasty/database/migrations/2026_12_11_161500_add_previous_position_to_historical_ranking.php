<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('league_participants', function (Blueprint $table) {
            $table->unsignedSmallInteger('ranking_previous_position')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('league_participants', function (Blueprint $table) {
            $table->dropColumn('ranking_previous_position');
        });
    }
};
