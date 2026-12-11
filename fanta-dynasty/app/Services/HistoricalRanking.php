<?php

namespace App\Services;

use App\Models\League;
use App\Models\LeagueParticipant;
use Illuminate\Support\Collection;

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
            ->get(['id', 'user_id', 'team_name', 'ranking_base_points', 'ranking_adjustment'])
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
                ];
            })
            ->sortBy([['points', 'desc'], ['name', 'asc'], ['id', 'asc']])
            ->values()
            ->map(fn (array $team, int $index) => [...$team, 'position' => $index + 1]);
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
