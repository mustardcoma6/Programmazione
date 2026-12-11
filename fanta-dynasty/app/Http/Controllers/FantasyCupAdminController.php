<?php

namespace App\Http\Controllers;

use App\Models\FantasyCupSetting;
use App\Models\FantasyRoundScore;
use App\Models\League;
use App\Models\LeagueParticipant;
use App\Services\FantasyCups;
use App\Services\FixtureImport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FantasyCupAdminController extends Controller
{
    public function settings(Request $request): JsonResponse
    {
        $league = $this->adminLeague($request);
        $teams = $this->teams($league);
        $data = $request->validate([
            'champions_teams' => ['present', 'array'],
            'europa_teams' => ['present', 'array'],
            'champions_teams.*' => ['integer', 'distinct', Rule::in($teams->modelKeys())],
            'europa_teams.*' => ['integer', 'distinct', Rule::in($teams->modelKeys())],
        ]);

        foreach (['champions_teams', 'europa_teams'] as $field) {
            if ($data[$field] && count($data[$field]) !== 5) {
                throw ValidationException::withMessages([$field => 'Seleziona esattamente cinque squadre per competizione.']);
            }
        }
        if (array_intersect($data['champions_teams'], $data['europa_teams'])) {
            throw ValidationException::withMessages(['europa_teams' => 'Una squadra non può appartenere a entrambi i gironi.']);
        }

        $settings = DB::transaction(function () use ($league, $data) {
            League::whereKey($league->id)->lockForUpdate()->firstOrFail();
            $settings = FantasyCupSetting::firstOrNew(['league_id' => $league->id]);
            foreach (['champions', 'europa'] as $competition) {
                $field = $competition.'_teams';
                $selected = array_map('intval', $data[$field]);
                sort($selected);
                if ($selected !== ($settings->$field ?? [])) {
                    $settings->{$competition.'_draw'} = null;
                }
                $settings->$field = $selected;
            }
            $settings->save();

            return $settings;
        }, 3);

        return response()->json(['settings' => $settings]);
    }

    public function saveScores(Request $request): JsonResponse
    {
        $league = $this->adminLeague($request);
        $teams = $this->teams($league);
        $data = $request->validate([
            'series_round' => ['required', 'integer', 'between:1,38'],
            'scores' => ['required', 'array', 'max:100'],
            'scores.*.id' => ['required', 'integer', 'distinct', Rule::in($teams->modelKeys())],
            'scores.*.fantasy_score' => ['nullable', 'numeric', 'between:0,999.99', 'decimal:0,2'],
        ]);

        $rows = array_map(fn ($row) => [
            'series_round' => $data['series_round'], 'participant_id' => $row['id'],
            'fantasy_score' => $row['fantasy_score'] ?? null,
        ], $data['scores']);
        $this->storeScores($league, $rows);

        return response()->json(['saved' => true]);
    }

    public function importScores(Request $request, FixtureImport $import): JsonResponse
    {
        $league = $this->adminLeague($request);
        $data = $request->validate([
            'scores' => ['required', 'array', 'max:1500'],
            'scores.*.series_round' => ['required', 'integer', 'between:1,38'],
            'scores.*.team' => ['required', 'string', 'max:120'],
            'scores.*.fantasy_score' => ['required', 'numeric', 'between:0,999.99', 'decimal:0,2'],
        ]);

        $teams = $this->teams($league)->groupBy(fn ($team) => $import->teamKey($team->team_name));
        $rows = [];
        foreach ($data['scores'] as $index => $row) {
            $line = $index + 1;
            $matches = $teams->get($import->teamKey($row['team']));
            if ($matches?->count() !== 1) {
                throw ValidationException::withMessages([
                    'scores' => "Punteggio {$line}: verifica che «{$row['team']}» corrisponda a una sola squadra della lega.",
                ]);
            }
            $team = $matches->first();
            $key = $row['series_round'].'-'.$team->id;
            if (isset($rows[$key])) {
                throw ValidationException::withMessages(['scores' => "Punteggio {$line}: squadra già presente nella stessa giornata."]);
            }

            $rows[$key] = [
                'series_round' => $row['series_round'], 'participant_id' => $team->id,
                'fantasy_score' => $row['fantasy_score'],
            ];
        }
        $this->storeScores($league, $rows);

        return response()->json(['count' => count($rows)]);
    }

    private function storeScores(League $league, array $rows): void
    {
        DB::transaction(function () use ($league, $rows): void {
            League::whereKey($league->id)->lockForUpdate()->firstOrFail();
            foreach (array_chunk($rows, 100) as $chunk) {
                FantasyRoundScore::upsert(
                    array_map(fn ($row) => ['league_id' => $league->id, ...$row], $chunk),
                    ['league_id', 'participant_id', 'series_round'],
                    ['fantasy_score'],
                );
            }
        }, 3);
    }

    public function saveDraw(Request $request, FantasyCups $cups): JsonResponse
    {
        $league = $this->adminLeague($request);
        $data = $request->validate([
            'competition' => ['required', 'in:champions,europa'],
            'semifinals' => ['required', 'array', 'list', 'size:2'],
            'semifinals.*' => ['required', 'array:first_id,second_id,winner,legs'],
            'semifinals.*.first_id' => ['required', 'integer'],
            'semifinals.*.second_id' => ['required', 'integer'],
            'semifinals.*.winner' => ['nullable', 'integer'],
            'semifinals.*.legs' => ['nullable', 'array:30,31'],
            'semifinals.*.legs.*' => ['array:first_score,second_score'],
            'semifinals.*.legs.*.first_score' => ['nullable', 'numeric', 'between:0,999.99', 'decimal:0,2'],
            'semifinals.*.legs.*.second_score' => ['nullable', 'numeric', 'between:0,999.99', 'decimal:0,2'],
            'final' => ['nullable', 'array:first_id,second_id,winner,legs'],
            'final.first_id' => ['nullable', 'integer'],
            'final.second_id' => ['nullable', 'integer'],
            'final.winner' => ['nullable', 'integer'],
            'final.legs' => ['nullable', 'array:34'],
            'final.legs.34' => ['array:first_score,second_score'],
            'final.legs.34.first_score' => ['nullable', 'numeric', 'between:0,999.99', 'decimal:0,2'],
            'final.legs.34.second_score' => ['nullable', 'numeric', 'between:0,999.99', 'decimal:0,2'],
        ]);

        DB::transaction(function () use ($league, $data, $cups): void {
            League::whereKey($league->id)->lockForUpdate()->firstOrFail();
            $competition = $data['competition'];
            $qualified = $cups->competitions($league)[$competition]['playoffs']['qualified'];
            $selected = [];
            $finalists = [];
            $semifinals = array_map(function ($tie) use (&$selected, &$finalists) {
                $tie['first_id'] = (int) $tie['first_id'];
                $tie['second_id'] = (int) $tie['second_id'];
                $pair = [$tie['first_id'], $tie['second_id']];
                array_push($selected, ...$pair);
                $winner = isset($tie['winner']) ? (int) $tie['winner'] : null;
                if ($winner && !in_array($winner, $pair, true)) {
                    throw ValidationException::withMessages(['semifinals' => 'Il vincitore deve essere una delle due squadre della semifinale.']);
                }
                if ($winner) {
                    $finalists[] = $winner;
                }

                return [...$tie, 'winner' => $winner];
            }, $data['semifinals']);

            if (count($qualified) !== 4 || count(array_unique($selected)) !== 4 || array_diff($selected, $qualified)) {
                throw ValidationException::withMessages(['semifinals' => 'Inserisci una sola volta ciascuna delle quattro squadre qualificate.']);
            }

            $final = $data['final'] ?? [];
            $previousFinalists = [(int) ($final['first_id'] ?? 0), (int) ($final['second_id'] ?? 0)];
            if ($finalists !== $previousFinalists) {
                $final = [];
            }
            $winner = isset($final['winner']) ? (int) $final['winner'] : null;
            if ($winner && !in_array($winner, $finalists, true)) {
                throw ValidationException::withMessages(['final' => 'Il vincitore della finale deve essere una delle due finaliste.']);
            }
            $final = count($finalists) === 2 ? [
                ...$final, 'first_id' => $finalists[0], 'second_id' => $finalists[1], 'winner' => $winner,
            ] : [];

            FantasyCupSetting::updateOrCreate(['league_id' => $league->id], [
                $competition.'_draw' => ['semifinals' => $semifinals, 'final' => $final],
            ]);
        }, 3);

        return response()->json(['saved' => true]);
    }

    private function adminLeague(Request $request): League
    {
        $league = $request->user()->leagues()->firstOrFail();
        abort_unless((int) $league->admin_id === (int) $request->user()->id, 403);

        return $league;
    }

    private function teams(League $league)
    {
        return LeagueParticipant::where('league_id', $league->id)->get(['id', 'team_name']);
    }
}
