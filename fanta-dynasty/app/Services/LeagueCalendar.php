<?php

namespace App\Services;

use App\Models\League;
use App\Models\LeagueFixture;
use App\Models\LeagueParticipant;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class LeagueCalendar
{
    public function fixtures(League $league): Collection
    {
        $fixtures = LeagueFixture::where('league_id', $league->id)
            ->with(['home:id,team_name', 'away:id,team_name'])->get();

        $dateByReference = $fixtures->filter(fn ($match) => $match->series_round && $match->match_date)
            ->groupBy('series_round')->map(fn ($rows) => $rows->pluck('match_date')->unique()->values());

        return $fixtures->map(function (LeagueFixture $match) use ($dateByReference): array {
            $referenceDates = $dateByReference->get($match->series_round, collect());

            return [
                'id' => $match->id,
                'competition' => $match->competition,
                'phase' => $match->phase,
                'group_name' => $match->group_name,
                'round' => $match->round,
                'series_round' => $match->series_round,
                'match_date' => $match->match_date ?? ($referenceDates->count() === 1 ? $referenceDates->first() : null),
                'home_id' => $match->home_id,
                'away_id' => $match->away_id,
                'home' => $match->home->team_name,
                'away' => $match->away->team_name,
                'home_score' => $match->home_score,
                'away_score' => $match->away_score,
            ];
        })->sortBy([
            ['match_date', 'asc'], ['series_round', 'asc'], ['round', 'asc'], ['id', 'asc'],
        ])->values();
    }

    public function upcoming(League $league, int $team): array
    {
        $today = now('Europe/Rome')->toDateString();
        $available = $this->fixtures($league)->filter(fn ($match) =>
            ($match['home_id'] === $team || $match['away_id'] === $team)
            && $match['home_score'] === null
            && ($match['match_date'] === null || $match['match_date'] >= $today)
        );
        $first = $available->filter(fn ($match) => $match['match_date'])->first()
            ?? $available->sortBy(fn ($match) => $match['series_round'] ?? $match['round'] ?? PHP_INT_MAX)->first();

        if (!$first) {
            return ['main' => null, 'league' => null];
        }

        $sameSlot = $available->filter(function ($match) use ($first): bool {
            if ($first['id'] === $match['id']) {
                return true;
            }

            if ($first['match_date'] && $match['match_date']) {
                return $first['match_date'] === $match['match_date'];
            }

            return $first['series_round'] && $first['series_round'] === $match['series_round'];
        });
        $cup = $sameSlot->first(fn ($match) => $match['competition'] !== 'campionato');
        $leagueMatch = $sameSlot->firstWhere('competition', 'campionato');

        return ['main' => $cup ?? $first, 'league' => $cup ? $leagueMatch : null];
    }

    public function participants(League $league): Collection
    {
        return LeagueParticipant::where('league_id', $league->id)
            ->orderByDesc('league_points')->orderByDesc('total_points')->orderBy('id')
            ->get(['id', 'user_id', 'team_name', 'league_points', 'total_points', 'games_played']);
    }

    public function isPoolMatch(array $match): bool
    {
        return $match['group_name'] !== '' || Str::startsWith(Str::lower($match['phase']), ['giornata ', 'girone ', 'fase di lega']);
    }

    public function cupTables(Collection $matches): array
    {
        $groups = $matches->filter(fn ($match) => $this->isPoolMatch($match))
            ->groupBy(fn ($match) => $match['group_name'] ?: 'Fase di lega');

        return $groups->map(function ($matches): array {
            $table = [];
            foreach ($matches as $match) {
                foreach (['home' => 'away', 'away' => 'home'] as $side => $opponent) {
                    $id = $match[$side.'_id'];
                    $table[$id] ??= [
                        'id' => $id, 'name' => $match[$side], 'played' => 0, 'wins' => 0,
                        'draws' => 0, 'losses' => 0, 'difference' => 0, 'goals' => 0, 'points' => 0,
                    ];
                    if ($match['home_score'] === null) {
                        continue;
                    }
                    $goals = $match[$side.'_score'];
                    $against = $match[$opponent.'_score'];
                    $outcome = $goals <=> $against;
                    $table[$id]['played']++;
                    $table[$id][match ($outcome) {1 => 'wins', 0 => 'draws', -1 => 'losses'}]++;
                    $table[$id]['difference'] += $goals - $against;
                    $table[$id]['goals'] += $goals;
                    $table[$id]['points'] += match ($outcome) {1 => 3, 0 => 1, -1 => 0};
                }
            }

            return collect($table)->sortBy([
                ['points', 'desc'], ['difference', 'desc'], ['goals', 'desc'], ['name', 'asc'],
            ])->values()->all();
        })->all();
    }
}
