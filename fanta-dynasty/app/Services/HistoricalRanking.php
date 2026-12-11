<?php

namespace App\Services;

use App\Models\League;
use App\Models\LeagueParticipant;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HistoricalRanking
{
    private const EUROPEAN_BONUSES = [
        'champions' => ['group' => 2, 'finalist' => 2, 'winner' => 3, 'runner_up' => 2],
        'europa' => ['group' => 1, 'finalist' => 1, 'winner' => 2, 'runner_up' => 1],
    ];

    public function __construct(private FantasyCups $cups) {}

    public function rows(League $league): Collection
    {
        $bonuses = $this->bonuses($this->cups->competitions($league));

        return LeagueParticipant::where('league_id', $league->id)
            ->get(['id', 'user_id', 'team_name', 'ranking_base_points', 'ranking_adjustment', 'ranking_previous_position'])
            ->map(function (LeagueParticipant $team) use ($bonuses): array {
                $base = (int) $team->ranking_base_points;
                $adjustment = (int) $team->ranking_adjustment;
                $byCompetition = $bonuses[$team->id] ?? [];
                $automatic = array_sum($byCompetition);

                return [
                    'id' => $team->id,
                    'user_id' => $team->user_id,
                    'name' => $team->team_name,
                    'base' => $base,
                    'adjustment' => $adjustment,
                    'bonuses' => $byCompetition,
                    'automatic' => $automatic,
                    'points' => $base + $automatic + $adjustment,
                    'previous_position' => $team->ranking_previous_position,
                ];
            })
            ->sortBy([['points', 'desc'], ['name', 'asc'], ['id', 'asc']])
            ->values()
            ->map(function (array $team, int $index): array {
                $position = $index + 1;

                return [
                    ...$team,
                    'position' => $position,
                    'movement' => $team['previous_position'] === null ? 0 : (int) $team['previous_position'] - $position,
                ];
            });
    }

    public function trackPositionChanges(League $league, Closure $update): mixed
    {
        return DB::transaction(function () use ($league, $update): mixed {
            League::whereKey($league->id)->lockForUpdate()->firstOrFail();
            $before = $this->rows($league)->pluck('position', 'id')->all();
            $result = $update();
            $after = $this->rows($league)->pluck('position', 'id')->all();

            if ($before !== $after) {
                foreach ($before as $id => $position) {
                    LeagueParticipant::where('league_id', $league->id)->whereKey($id)
                        ->update(['ranking_previous_position' => $position]);
                }
            }

            return $result;
        }, 3);
    }

    private function bonuses(array $cups): array
    {
        $bonuses = [];
        foreach (self::EUROPEAN_BONUSES as $competition => $points) {
            $cup = $cups[$competition];
            foreach (array_keys($cup['teams']) as $id) {
                $bonuses[$id][$competition] = $points['group'];
            }

            $finalists = array_filter(array_column($cup['playoffs']['semifinals'], 'winner'));
            $winner = $cup['playoffs']['final']['winner'];
            foreach ($finalists as $id) {
                $bonuses[$id][$competition] += $points['finalist'];
                if ($winner !== null) {
                    $bonuses[$id][$competition] += $id === $winner ? $points['winner'] : $points['runner_up'];
                }
            }
        }

        $winner = $cups['coppa']['winner'];
        if ($winner !== null) {
            $bonuses[$winner]['coppa'] = 1;
        }

        return $bonuses;
    }
}
