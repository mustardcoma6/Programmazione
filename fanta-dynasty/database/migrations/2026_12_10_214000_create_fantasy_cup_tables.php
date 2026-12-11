<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('fantasy_round_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('league_id')->constrained()->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained('league_participants')->cascadeOnDelete();
            $table->unsignedSmallInteger('series_round');
            $table->decimal('fantasy_score', 8, 2)->nullable();
            $table->timestamps();

            $table->unique(['league_id', 'participant_id', 'series_round'], 'fantasy_round_score_identity');
        });

        Schema::create('fantasy_cup_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('league_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('champions_teams')->nullable();
            $table->json('europa_teams')->nullable();
            $table->json('champions_draw')->nullable();
            $table->json('europa_draw')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fantasy_cup_settings');
        Schema::dropIfExists('fantasy_round_scores');
    }
};
