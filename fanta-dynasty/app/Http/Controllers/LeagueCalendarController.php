<?php

namespace App\Http\Controllers;

use App\Models\FantasyCupSetting;
use App\Models\FantasyRoundScore;
use App\Models\League;
use App\Models\LeagueParticipant;
use App\Models\LeagueFixture;
use App\Services\FantasyCups;
use App\Services\FixtureImport;
use App\Services\LeagueCalendar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LeagueCalendarController extends Controller
{
    public function calendar(Request $request, LeagueCalendar $calendar): Response
    {
        $league = $this->league($request);
        $teams = $calendar->participants($league);

        return Inertia::render('Lega/Calendario', [
            'leagues' => [$league],
            'teams' => $teams->map(fn ($team) => $team->only('id', 'team_name'))->values(),
            'myTeamId' => $teams->firstWhere('user_id', $request->user()->id)?->id,
            'fixtures' => $calendar->fixtures($league),
        ]);
    }

    public function standings(Request $request, LeagueCalendar $calendar, FantasyCups $cups): Response
    {
        $league = $this->league($request);
        $teams = $calendar->participants($league);

        return Inertia::render('Lega/Classifica', [
            'leagues' => [$league],
            'myTeamId' => $teams->firstWhere('user_id', $request->user()->id)?->id,
            'leagueTable' => $teams,
            'cups' => $cups->competitions($league),
        ]);
    }

    public function edit(Request $request, FantasyCups $cups): Response
    {
        $league = $this->adminLeague($request);

        return Inertia::render('Admin/CalendarManage', [
            'leagues' => [$league],
            'teams' => LeagueParticipant::where('league_id', $league->id)->orderBy('team_name')->get(['id', 'team_name']),
            'cupSettings' => FantasyCupSetting::where('league_id', $league->id)->first(),
            'cups' => $cups->competitions($league),
            'scores' => FantasyRoundScore::where('league_id', $league->id)->get(['participant_id', 'series_round', 'fantasy_score']),
        ]);
    }

    public function preview(Request $request, FixtureImport $import): JsonResponse
    {
        $league = $this->adminLeague($request);
        [$competition, $matches] = $import->prepare($request, $league);

        return response()->json(['competition' => $competition, 'matches' => $matches]);
    }

    public function publish(Request $request, FixtureImport $import): JsonResponse
    {
        $league = $this->adminLeague($request);
        [$competition, $matches] = $import->prepare($request, $league);
        $import->publish($league, $competition, $matches);

        return response()->json(['count' => count($matches)]);
    }

    private function league(Request $request): League
    {
        return $request->user()->leagues()->firstOrFail();
    }

    private function adminLeague(Request $request): League
    {
        $league = $this->league($request);
        abort_unless((int) $league->admin_id === (int) $request->user()->id, 403);

        return $league;
    }
}
