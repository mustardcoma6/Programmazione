<?php

namespace App\Services;

use App\Models\FantasyCupSetting;
use App\Models\FantasyRoundScore;
use App\Models\League;
use App\Models\LeagueParticipant;
use Illuminate\Support\Collection;

class FantasyCups
{
    public function __construct(private FormulaUno $formula) {}

    public function competitions(League $league): array
    {
        $allTeams = LeagueParticipant::where('league_id', $league->id)->orderBy('team_name')->pluck('team_name', 'id')->all();
        $settings = FantasyCupSetting::where('league_id', $league->id)->first();
        $scores = FantasyRoundScore::where('league_id', $league->id)
            ->get()->groupBy('series_round')
            ->map(fn ($rows) => $rows->keyBy('participant_id')->toArray())->all();

        $cups = [];
        foreach (['champions', 'europa', 'coppa'] as $competition) {
            $italian = $competition === 'coppa';
            $members = $italian ? $allTeams : array_intersect_key($allTeams, array_flip($settings?->{$competition.'_teams'} ?? []));
            $ready = count($members) === ($italian ? 10 : 5);
            $result = $this->formula->standings(
                $members,
                $scores,
                $italian ? FormulaUno::ITALIAN_ROUNDS : FormulaUno::EUROPEAN_ROUNDS,
                $italian ? FormulaUno::ITALIAN_POINTS : FormulaUno::EUROPEAN_POINTS,
                $italian ? FormulaUno::ITALIAN_DAILY_PRIZE : 0,
            );

            $winner = $italian && $ready && $result['complete'] && $result['table'][1]['position'] !== 1
                ? $result['table'][0]['id'] : null;

            $cups[$competition] = [
                ...$result, 'ready' => $ready, 'teams' => $members,
                'playoffs' => $italian ? null : $this->formula->playoffs($result, $members, $settings?->{$competition.'_draw'} ?? []),
                'winner' => $winner,
            ];
        }

        return $cups;
    }

    public function fixtures(League $league): Collection
    {
        $events = [];
        foreach ($this->competitions($league) as $competition => $cup) {
            if (!$cup['ready']) {
                continue;
            }

            $phase = $competition === 'coppa' ? 'Formula Uno' : 'Fase a gironi';
            $turn = 0;
            foreach ($cup['days'] as $round => $day) {
                $turn++;
                foreach ($day['rows'] as $entry) {
                    $events[] = [
                        ...$this->event($competition, $round, $phase.' · Giornata '.$turn),
                        'id' => "{$competition}-{$round}-{$entry['id']}",
                        'home_id' => $entry['id'], 'home' => $entry['name'],
                        'is_formula' => true, 'played' => $day['status'] !== 'pending',
                        'fantasy_score' => $entry['fantasy_score'], 'formula_points' => $entry['points'],
                    ];
                }
            }

            if (!$cup['playoffs']) {
                continue;
            }
            $ties = [...$cup['playoffs']['semifinals'], $cup['playoffs']['final']];
            foreach ($ties as $tie) {
                if (!$tie['first_id'] || !$tie['second_id']) {
                    continue;
                }

                foreach ($tie['legs'] as $index => $leg) {
                    $round = $leg['series_round'];
                    $phase = $tie['phase'].(count($tie['legs']) === 1 ? '' : ($index === 0 ? ' · Andata' : ' · Ritorno'));
                    $events[] = [
                        ...$this->event($competition, $round, $phase),
                        'id' => "{$competition}-{$round}-{$tie['first_id']}-{$tie['second_id']}",
                        'home_id' => $index === 0 ? $tie['first_id'] : $tie['second_id'],
                        'away_id' => $index === 0 ? $tie['second_id'] : $tie['first_id'],
                        'home' => $index === 0 ? $tie['first'] : $tie['second'],
                        'away' => $index === 0 ? $tie['second'] : $tie['first'],
                        'home_score' => $index === 0 ? $leg['first_score'] : $leg['second_score'],
                        'away_score' => $index === 0 ? $leg['second_score'] : $leg['first_score'],
                        'played' => $leg['first_score'] !== null && $leg['second_score'] !== null,
                        'is_playoff' => true,
                    ];
                }
            }
        }

        return collect($events);
    }

    private function event(string $competition, int $round, string $phase): array
    {
        return [
            'competition' => $competition, 'phase' => $phase, 'group_name' => '', 'round' => null,
            'series_round' => $round, 'match_date' => null,
            'away_id' => null, 'away' => null, 'home_score' => null, 'away_score' => null,
        ];
    }
}
