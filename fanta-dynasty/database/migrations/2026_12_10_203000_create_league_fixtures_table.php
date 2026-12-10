<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('league_fixtures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('league_id')->constrained()->cascadeOnDelete();
            $table->foreignId('home_id')->constrained('league_participants')->cascadeOnDelete();
            $table->foreignId('away_id')->constrained('league_participants')->cascadeOnDelete();
            $table->string('competition', 20);
            $table->string('phase', 70);
            $table->string('group_name', 50)->default('');
            $table->unsignedSmallInteger('round')->nullable();
            $table->unsignedSmallInteger('series_round')->nullable();
            $table->date('match_date')->nullable();
            $table->unsignedSmallInteger('home_score')->nullable();
            $table->unsignedSmallInteger('away_score')->nullable();
            $table->timestamps();

            $table->unique(['league_id', 'competition', 'phase', 'group_name', 'home_id', 'away_id'], 'league_fixture_identity');
            $table->index(['league_id', 'competition', 'match_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('league_fixtures');
    }
};
