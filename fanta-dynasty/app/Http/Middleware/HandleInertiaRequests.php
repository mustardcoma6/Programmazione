<?php

namespace App\Http\Middleware;

use App\Models\LeagueParticipant;
use App\Services\LeagueCalendar;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();
        $leagues = $user?->leagues()->get();

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user,
            ],
            // Condividiamo le leghe globalmente per far funzionare il menu in ogni pagina
            'leagues' => $leagues ?? [],
            'competitionTheme' => function () use ($request, $user, $leagues): ?string {
                $league = $leagues?->first();
                if ($league === null || $request->routeIs('dashboard')) {
                    return null;
                }

                $teamId = LeagueParticipant::where('league_id', $league->id)
                    ->where('user_id', $user->id)
                    ->value('id');

                return $teamId === null
                    ? null
                    : (app(LeagueCalendar::class)->upcoming($league, (int) $teamId)['main']['competition'] ?? null);
            },
            'flash' => [
                'message' => fn () => $request->session()->get('message'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ]);
    }
}
