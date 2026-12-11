<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('league_participants', function (Blueprint $table) {
            $table->unsignedInteger('ranking_base_points')->default(0);
            $table->integer('ranking_adjustment')->default(0);
        });

        $historicalPoints = [
            'santos' => 49,
            'botafogo' => 44,
            'palmeiras' => 43,
            'atleticogmineiro' => 36,
            'atleticomineiro' => 36,
            'vascodegama' => 30,
            'vascodagama' => 30,
            'corinthians' => 30,
            'flamengo' => 26,
            'cruzeiroec' => 18,
            'cruzieiroec' => 18,
            'cruzeiro' => 18,
        ];
        $normalize = static fn (string $name): string => preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($name)));
        $leagueIds = DB::table('leagues')->get(['id', 'name'])
            ->filter(fn ($league) => $normalize($league->name) === 'brasileirao')
            ->pluck('id');

        foreach (DB::table('league_participants')->whereIn('league_id', $leagueIds)->get(['id', 'team_name']) as $team) {
            $points = $historicalPoints[$normalize($team->team_name)] ?? 0;
            if ($points > 0) {
                DB::table('league_participants')->where('id', $team->id)->update(['ranking_base_points' => $points]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('league_participants', function (Blueprint $table) {
            $table->dropColumn(['ranking_base_points', 'ranking_adjustment']);
        });
    }
};
