<?php

namespace App\Http\Controllers;

use App\Models\League;
use App\Models\LeagueFixture;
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

    public function standings(Request $request, LeagueCalendar $calendar): Response
    {
        $league = $this->league($request);
        $teams = $calendar->participants($league);
        $fixtures = $calendar->fixtures($league)->groupBy('competition');

        return Inertia::render('Lega/Classifica', [
            'leagues' => [$league],
            'myTeamId' => $teams->firstWhere('user_id', $request->user()->id)?->id,
            'leagueTable' => $teams,
            'cupTables' => [
                'champions' => $calendar->cupTables($fixtures->get('champions', collect())),
                'europa' => $calendar->cupTables($fixtures->get('europa', collect())),
            ],
            'knockouts' => [
                'champions' => $fixtures->get('champions', collect())->reject(fn ($match) => $calendar->isPoolMatch($match))->values(),
                'europa' => $fixtures->get('europa', collect())->reject(fn ($match) => $calendar->isPoolMatch($match))->values(),
                'coppa' => $fixtures->get('coppa', collect()),
            ],
        ]);
    }

    public function edit(Request $request): Response
    {
        $league = $this->adminLeague($request);

        return Inertia::render('Admin/CalendarManage', ['leagues' => [$league]]);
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
