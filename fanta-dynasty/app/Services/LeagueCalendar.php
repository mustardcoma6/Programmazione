<?php

namespace App\Services;

use App\Models\League;
use App\Models\LeagueFixture;
use App\Models\LeagueParticipant;
use Illuminate\Support\Collection;

class LeagueCalendar
{
    public function __construct(private FantasyCups $cups) {}

    public function fixtures(League $league): Collection
    {
        $fixtures = LeagueFixture::where('league_id', $league->id)->where('competition', 'campionato')
            ->with(['home:id,team_name', 'away:id,team_name'])->get();

        $dateByReference = $fixtures->filter(fn ($match) => $match->series_round && $match->match_date)
            ->groupBy('series_round')->map(fn ($rows) => $rows->pluck('match_date')->unique()->values());

        $leagueMatches = $fixtures->map(function (LeagueFixture $match) use ($dateByReference): array {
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
        });

        $cupMatches = $this->cups->fixtures($league)->map(function (array $match) use ($dateByReference): array {
            $dates = $dateByReference->get($match['series_round'], collect());
            $match['match_date'] = $dates->count() === 1 ? $dates->first() : null;

            return $match;
        });

        return $leagueMatches->concat($cupMatches)->sortBy([
            ['match_date', 'asc'], ['series_round', 'asc'], ['round', 'asc'], ['id', 'asc'],
        ])->values();
    }

    public function upcoming(League $league, int $team): array
    {
        $today = now('Europe/Rome')->toDateString();
        $available = $this->fixtures($league)->filter(fn ($match) =>
            ($match['home_id'] === $team || $match['away_id'] === $team)
            && !($match['played'] ?? ($match['home_score'] !== null))
            && ($match['match_date'] === null || $match['match_date'] >= $today)
        );
        $first = $available->sortBy([
            fn ($a, $b) => ($a['series_round'] ?? $a['round'] ?? PHP_INT_MAX)
                <=> ($b['series_round'] ?? $b['round'] ?? PHP_INT_MAX),
            ['match_date', 'asc'],
        ])->first();
        if (!$first) {
            return ['main' => null, 'league' => null];
        }

        $sameSlot = $available->filter(function ($match) use ($first): bool {
            if ($first['id'] === $match['id']) {
                return true;
            }

            if ($first['series_round'] && $match['series_round']) {
                return $first['series_round'] === $match['series_round'];
            }

            return $first['match_date'] && $first['match_date'] === $match['match_date'];
        });
        $cup = $sameSlot->first(fn ($match) => $match['is_playoff'] ?? false)
            ?? $sameSlot->first(fn ($match) => $match['competition'] !== 'campionato');
        $leagueMatch = $sameSlot->firstWhere('competition', 'campionato');

        return ['main' => $cup ?? $first, 'league' => $cup ? $leagueMatch : null];
    }

    public function participants(League $league): Collection
    {
        return LeagueParticipant::where('league_id', $league->id)
            ->orderByDesc('league_points')->orderByDesc('total_points')->orderBy('id')
            ->get(['id', 'user_id', 'team_name', 'league_points', 'total_points', 'games_played']);
    }
}
