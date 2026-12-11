<?php

namespace App\Http\Controllers;

use App\Models\League;
use App\Models\LeagueParticipant;
use App\Models\LeagueTrophy;
use App\Services\FantasyCups;
use App\Services\LeagueCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LeagueTrophyController extends Controller
{
    public function __construct(private FantasyCups $cups, private LeagueCalendar $calendar) {}

    public function show(Request $request): Response
    {
        $league = $request->user()->leagues()->firstOrFail();
        $team = $this->teams($league)->where('user_id', $request->user()->id)->firstOrFail();

        return Inertia::render('Societa/Trofei', [
            'leagueName' => $league->name,
            'teamName' => $team->team_name,
            'trophies' => $this->trophies($league)->where('winner_id', $team->id)
                ->orderBy('season')->orderBy('competition')->get(['id', 'season', 'competition']),
        ]);
    }

    public function edit(Request $request): Response
    {
        $league = $this->adminLeague($request);
        $teams = $this->teams($league)->orderBy('team_name')->get(['id', 'team_name']);
        $candidates = collect($this->candidates($league))
            ->map(fn ($id) => $teams->firstWhere('id', $id));

        return Inertia::render('Admin/Trofei', [
            'leagueName' => $league->name,
            'season' => $this->activeSeason($league),
            'teams' => $teams,
            'candidates' => $candidates,
            'trophies' => $this->trophies($league)->orderByDesc('season')->get(),
        ]);
    }

    public function season(Request $request): RedirectResponse
    {
        $league = $this->adminLeague($request);
        $data = $request->validate(['season' => ['required', 'integer', 'between:1900,2100']]);
        $league->forceFill(['trophy_season' => $data['season']])->save();

        return back()->with('message', 'Stagione dei risultati aggiornata.');
    }

    public function publish(Request $request): RedirectResponse
    {
        $league = $this->adminLeague($request);
        $data = $request->validate([
            'competition' => ['required', Rule::in(LeagueTrophy::COMPETITIONS)],
            'season' => ['required', 'integer'],
            'winner_id' => ['required', 'integer'],
        ]);

        DB::transaction(function () use ($league, $data): void {
            $current = League::whereKey($league->id)->lockForUpdate()->firstOrFail();
            $season = $this->activeSeason($current);
            $winner = $this->candidates($current)[$data['competition']];
            if ($season !== (int) $data['season'] || ($winner === null || (int) $winner !== (int) $data['winner_id'])) {
                throw ValidationException::withMessages(['competition' => 'Stagione o risultato aggiornati. Ricarica la pagina e ricontrolla la vincitrice.']);
            }

            $this->record($current, $season, $data['competition'], (int) $winner);
            if ($current->trophy_season === null) {
                $current->forceFill(['trophy_season' => $season])->save();
            }
        }, 3);

        return back()->with('message', 'Trofeo pubblicato.');
    }

    public function store(Request $request): RedirectResponse
    {
        $league = $this->adminLeague($request);
        $data = $request->validate([
            'season' => ['required', 'integer', 'min:1900'],
            'competition' => ['required', Rule::in(LeagueTrophy::COMPETITIONS)],
            'winner_id' => ['required', 'integer'],
        ]);

        DB::transaction(function () use ($league, $data): void {
            $current = League::whereKey($league->id)->lockForUpdate()->firstOrFail();
            if ((int) $data['season'] >= $this->activeSeason($current)) {
                throw ValidationException::withMessages(['season' => 'Inserisci una stagione precedente a quella dei risultati correnti.']);
            }
            $this->record($current, (int) $data['season'], $data['competition'], (int) $data['winner_id']);
        }, 3);

        return back()->with('message', 'Titolo storico salvato.');
    }

    public function correct(Request $request, int $trophy): RedirectResponse
    {
        $league = $this->adminLeague($request);
        $data = $request->validate(['winner_id' => ['required', 'integer']]);

        DB::transaction(function () use ($league, $data, $trophy): void {
            League::whereKey($league->id)->lockForUpdate()->firstOrFail();
            $record = $this->trophies($league)->findOrFail($trophy);
            $winner = $this->winner($league, (int) $data['winner_id']);
            $record->update(['winner_id' => $winner->id, 'winner_name' => $winner->team_name]);
        }, 3);

        return back()->with('message', 'Vincitrice corretta.');
    }

    private function candidates(League $league): array
    {
        $standings = $this->calendar->participants($league);
        $first = $standings->first();
        $second = $standings->get(1);
        $tied = $first && $second && $first->league_points == $second->league_points && $first->total_points == $second->total_points;
        $cups = $this->cups->competitions($league);

        return [
            'campionato' => $first && $first->games_played > 0 && !$tied ? (int) $first->id : null,
            'coppa' => $cups['coppa']['winner'],
            'champions' => $cups['champions']['playoffs']['final']['winner'],
            'europa' => $cups['europa']['playoffs']['final']['winner'],
        ];
    }

    private function record(League $league, int $season, string $competition, int $winnerId): void
    {
        $winner = $this->winner($league, $winnerId);
        $existing = $this->trophies($league)->where('season', $season)->where('competition', $competition)->first();
        if ($existing) {
            if ((int) $existing->winner_id !== $winnerId) {
                throw ValidationException::withMessages(['competition' => 'Questa competizione ha già una vincitrice per la stagione selezionata. Usa Correggi.']);
            }

            return;
        }

        LeagueTrophy::create([
            'league_id' => $league->id,
            'winner_id' => $winnerId,
            'winner_name' => $winner->team_name,
            'season' => $season,
            'competition' => $competition,
        ]);
    }

    private function winner(League $league, int $id): LeagueParticipant
    {
        return $this->teams($league)->find($id)
            ?? throw ValidationException::withMessages(['winner_id' => 'Scegli una squadra appartenente alla tua lega.']);
    }

    private function activeSeason(League $league): int
    {
        $today = now('Europe/Rome');

        return (int) ($league->trophy_season ?? ($today->month < 7 ? $today->year - 1 : $today->year));
    }

    private function adminLeague(Request $request): League
    {
        $league = $request->user()->leagues()->firstOrFail();
        abort_unless((int) $league->admin_id === (int) $request->user()->id, 403);

        return $league;
    }

    private function teams(League $league)
    {
        return LeagueParticipant::where('league_id', $league->id);
    }

    private function trophies(League $league)
    {
        return LeagueTrophy::where('league_id', $league->id);
    }
}
