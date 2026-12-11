<?php

namespace App\Services;

use App\Models\FantasyRoundScore;
use App\Models\League;
use App\Models\LeagueFixture;
use App\Models\LeagueParticipant;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FixtureImport
{
    public function prepare(Request $request, League $league): array
    {
        $data = $request->validate([
            'competition' => ['required', 'in:campionato'],
            'matches' => ['required', 'array', 'min:1', 'max:1500'],
            'matches.*.home' => ['required', 'string', 'max:120'],
            'matches.*.away' => ['required', 'string', 'max:120'],
            'matches.*.phase' => ['required', 'string', 'max:70'],
            'matches.*.group_name' => ['nullable', 'string', 'max:50'],
            'matches.*.round' => ['nullable', 'integer', 'between:1,999'],
            'matches.*.series_round' => ['nullable', 'integer', 'between:1,999'],
            'matches.*.match_date' => ['nullable', 'date_format:Y-m-d'],
            'matches.*.home_score' => ['nullable', 'required_with:matches.*.away_score', 'integer', 'between:0,999'],
            'matches.*.away_score' => ['nullable', 'required_with:matches.*.home_score', 'integer', 'between:0,999'],
            'matches.*.home_fantasy_score' => ['nullable', 'numeric', 'between:0,999.99', 'decimal:0,2'],
            'matches.*.away_fantasy_score' => ['nullable', 'numeric', 'between:0,999.99', 'decimal:0,2'],
        ]);

        $teams = LeagueParticipant::where('league_id', $league->id)->get(['id', 'team_name'])
            ->groupBy(fn (LeagueParticipant $team) => $this->teamKey($team->team_name));

        $matches = [];
        $seen = [];
        foreach ($data['matches'] as $index => $match) {
            $line = $index + 1;
            $home = $this->findTeam($teams->get($this->teamKey($match['home'])), $match['home'], $line);
            $away = $this->findTeam($teams->get($this->teamKey($match['away'])), $match['away'], $line);
            $group = Str::squish($match['group_name'] ?? '');
            $phase = Str::squish($match['phase']);

            if ($home->id === $away->id) {
                throw ValidationException::withMessages(['matches' => "Partita {$line}: le due squadre coincidono."]);
            }

            $key = json_encode([Str::lower($phase), Str::lower($group), $home->id, $away->id]);
            if (isset($seen[$key])) {
                throw ValidationException::withMessages(['matches' => "Partita {$line}: incontro duplicato nel file."]);
            }
            $seen[$key] = true;

            $matches[] = [
                ...$match,
                'phase' => $phase,
                'group_name' => $group,
                'home_id' => $home->id,
                'away_id' => $away->id,
                'home' => $home->team_name,
                'away' => $away->team_name,
            ];
        }

        return [$data['competition'], $matches];
    }

    public function publish(League $league, string $competition, array $matches): void
    {
        DB::transaction(function () use ($league, $competition, $matches): void {
            League::whereKey($league->id)->lockForUpdate()->firstOrFail();

            foreach ($matches as $match) {
                $fixture = LeagueFixture::firstOrNew([
                    'league_id' => $league->id,
                    'competition' => $competition,
                    ...Arr::only($match, ['home_id', 'away_id', 'phase', 'group_name']),
                ]);
                $updates = Arr::only($match, ['round', 'series_round', 'match_date', 'home_score', 'away_score']);
                $fixture->fill(array_filter($updates, fn ($value) => $value !== null))->save();

                if (($match['series_round'] ?? 0) >= 1 && $match['series_round'] <= 38) {
                    foreach (['home', 'away'] as $side) {
                        $values = array_filter([
                            'fantasy_score' => $match[$side.'_fantasy_score'] ?? null,
                        ], fn ($value) => $value !== null);
                        if ($values) {
                            FantasyRoundScore::updateOrCreate([
                                'league_id' => $league->id,
                                'series_round' => $match['series_round'],
                                'participant_id' => $match[$side.'_id'],
                            ], $values);
                        }
                    }
                }
            }
        }, 3);
    }

    public function teamKey(string $name): string
    {
        $name = preg_replace('/[^a-z0-9 ]/', '', Str::lower(Str::ascii($name)));
        $name = Str::squish($name);

        return match ($name) {
            'atletico g mineiro' => 'atletico mineiro',
            'botafogo de futebol e regatas' => 'botafogo',
            'sc corinthians 1910', 'corinthians 1910' => 'corinthians',
            'sao paulo fc' => 'sao paulo',
            'vasco da gama' => 'vasco de gama',
            'cruzieiro ec' => 'cruzeiro ec',
            default => $name,
        };
    }

    private function findTeam($candidates, string $name, int $line): LeagueParticipant
    {
        if ($candidates?->count() !== 1) {
            throw ValidationException::withMessages([
                'matches' => "Partita {$line}: verifica che «{$name}» corrisponda a una sola squadra della lega.",
            ]);
        }

        return $candidates->first();
    }
}
