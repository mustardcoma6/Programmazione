<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('leagues', function (Blueprint $table) {
            $table->unsignedSmallInteger('trophy_season')->nullable();
        });

        Schema::create('league_trophies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('league_id')->constrained()->cascadeOnDelete();
            $table->foreignId('winner_id')->nullable()->constrained('league_participants')->nullOnDelete();
            $table->string('winner_name');
            $table->unsignedSmallInteger('season');
            $table->string('competition', 20);
            $table->timestamps();

            $table->unique(['league_id', 'season', 'competition'], 'league_trophies_one_winner');
            $table->index(['league_id', 'winner_id', 'season']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('league_trophies');
        Schema::table('leagues', function (Blueprint $table) {
            $table->dropColumn('trophy_season');
        });
    }
};
