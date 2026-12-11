<?php

namespace App\Http\Controllers;

use App\Models\League;
use App\Models\LeagueParticipant;
use App\Services\HistoricalRanking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class HistoricalRankingController extends Controller
{
    public function index(Request $request, HistoricalRanking $ranking): Response
    {
        $league = $request->user()->leagues()->first();

        return Inertia::render('Lega/Ranking', [
            'ranking' => $league ? $ranking->rows($league) : [],
            'lastUpdate' => now()->format('d/m/Y'),
        ]);
    }

    public function edit(Request $request, HistoricalRanking $ranking): Response
    {
        $league = $this->adminLeague($request);

        return Inertia::render('Admin/Ranking', ['ranking' => $ranking->rows($league)]);
    }

    public function update(Request $request, HistoricalRanking $ranking): RedirectResponse
    {
        $league = $this->adminLeague($request);
        $data = $request->validate([
            'adjustments' => ['required', 'array', 'list', 'max:100'],
            'adjustments.*.id' => ['required', 'integer', 'distinct', Rule::exists('league_participants', 'id')->where('league_id', $league->id)],
            'adjustments.*.points' => ['required', 'integer', 'between:-1000000,1000000'],
        ]);

        $ranking->trackPositionChanges($league, function () use ($league, $data): void {
            foreach ($data['adjustments'] as $row) {
                LeagueParticipant::where('league_id', $league->id)->whereKey($row['id'])
                    ->update(['ranking_adjustment' => $row['points']]);
            }
        });

        return to_route('admin.rankings.edit');
    }

    private function adminLeague(Request $request): League
    {
        $league = $request->user()->leagues()->firstOrFail();
        abort_unless((int) $league->admin_id === (int) $request->user()->id, 403);

        return $league;
    }
}
