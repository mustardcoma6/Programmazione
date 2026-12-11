<?php

use App\Http\Controllers\{ProfileController, LeagueController, PlayerController, MarketController, LineupController, TeamController};
use App\Http\Controllers\LeagueCalendarController;
use App\Http\Controllers\LeagueTrophyController;
use App\Http\Controllers\HistoricalRankingController;
use App\Http\Controllers\FantasyCupAdminController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () { return Inertia::render('Welcome'); });

Route::middleware(['auth'])->group(function () {
    // HOME
    Route::get('/dashboard', [LeagueController::class, 'dashboard'])->name('dashboard');

    // SOCIETÀ
    Route::get('/rosa', [MarketController::class, 'myRosterPage'])->name('roster.index');
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/societa/formazione', function() { return redirect()->route('lineup.index'); })->name('roster.lineup');
    Route::get('/societa/finanze', [MarketController::class, 'financesPage'])->name('roster.finances');
    Route::get('/societa/sala-trofei', [LeagueTrophyController::class, 'show'])->name('societa.trophies');
    Route::get('/societa/primavera', [MarketController::class, 'primaveraPage'])->name('roster.primavera');

    // LEGA
    Route::get('/lega/calendario', [LeagueCalendarController::class, 'calendar'])->name('league.calendar');
    Route::get('/lega/classifica', [LeagueCalendarController::class, 'standings'])->name('league.standings');
    Route::get('/societa-anagrafe', [LeagueController::class, 'societaIndex'])->name('societa.index');
    Route::get('/lega/ranking', [HistoricalRankingController::class, 'index'])->name('league.ranking');
    Route::get('/lega/sala-trofei', function() { return redirect()->route('societa.trophies'); })->name('league.trophies');
    Route::get('/players', [PlayerController::class, 'index'])->name('players.index');
    Route::get('/storia', function() { return Inertia::render('History/Index'); })->name('history.index');

    // CALCIOMERCATO
    Route::get('/calciomercato', [MarketController::class, 'auctions'])->name('market.auctions');
    Route::get('/admin/mercato/sessioni', [MarketController::class, 'sessions'])->name('market.sessions');
    Route::get('/admin/mercato/cronologia', [MarketController::class, 'history'])->name('market.history');
    Route::post('/market/sessions/save', [MarketController::class, 'storeSession'])->name('market.sessions.store');
    Route::post('/market/close-all', [MarketController::class, 'closeMarketNow'])->name('market.close-all');

    // GESTIONE ADMIN
    Route::get('/admin/gestione-trofei', [LeagueTrophyController::class, 'edit'])->name('admin.trophies.edit');
    Route::patch('/admin/gestione-trofei/stagione', [LeagueTrophyController::class, 'season'])->name('admin.trophies.season');
    Route::post('/admin/gestione-trofei/pubblica', [LeagueTrophyController::class, 'publish'])->name('admin.trophies.publish');
    Route::post('/admin/gestione-trofei/storico', [LeagueTrophyController::class, 'store'])->name('admin.trophies.store');
    Route::patch('/admin/gestione-trofei/{trophy}', [LeagueTrophyController::class, 'correct'])->whereNumber('trophy')->name('admin.trophies.correct');
    Route::get('/admin/gestione-ranking', [HistoricalRankingController::class, 'edit'])->name('admin.rankings.edit');
    Route::patch('/admin/gestione-ranking', [HistoricalRankingController::class, 'update'])->name('admin.rankings.update');
    Route::get('/admin/gestione-rose', [LeagueController::class, 'manageRosters'])->name('admin.rosters');
    Route::get('/admin/gestione-budget', [LeagueController::class, 'manageCredits'])->name('admin.credits');
    Route::get('/admin/gestione-listone', [PlayerController::class, 'adminIndex'])->name('admin.players');
    Route::get('/admin/gestione-finanze', [LeagueController::class, 'manageFinances'])->name('admin.finances');
    Route::get('/admin/gestione-primavera', [LeagueController::class, 'managePrimavera'])->name('admin.primavera');
    Route::get('/admin/gestione-calendario', [LeagueCalendarController::class, 'edit'])->name('admin.calendar.edit');
    Route::post('/admin/gestione-calendario/coppe', [FantasyCupAdminController::class, 'settings'])->name('admin.cups.settings');
    Route::post('/admin/gestione-calendario/fantapunteggi', [FantasyCupAdminController::class, 'saveScores'])->name('admin.cups.scores');
    Route::post('/admin/gestione-calendario/importa-fantapunteggi', [FantasyCupAdminController::class, 'importScores'])->name('admin.cups.import-scores');
    Route::post('/admin/gestione-calendario/sorteggio', [FantasyCupAdminController::class, 'saveDraw'])->name('admin.cups.draw');

    Route::post('/admin/campionato/calendario/anteprima', [LeagueCalendarController::class, 'preview'])->name('admin.calendar.preview');
    Route::post('/admin/campionato/calendario', [LeagueCalendarController::class, 'publish'])->name('admin.calendar.publish');
    Route::get('/admin/campionato', [LeagueController::class, 'editCampionato'])->name('admin.campionato.edit');
    Route::post('/admin/campionato', [LeagueController::class, 'updateCampionato'])->name('admin.campionato.update');
  

    // AZIONI
    Route::post('/admin/players/bulk', [PlayerController::class, 'bulkImport'])->name('admin.players.bulk-import');
    Route::post('/admin/players/mass-update', [PlayerController::class, 'massUpdateQuotations'])->name('admin.players.mass-update');
    Route::post('/admin/update-resources', [LeagueController::class, 'updateResources'])->name('admin.resources.update');
    Route::post('/admin/assign-player', [LeagueController::class, 'assignPlayer'])->name('admin.assign');
    Route::post('/admin/assign-manual', [LeagueController::class, 'assignManualPlayer'])->name('admin.assign.manual');
    Route::post('/admin/remove-player', [LeagueController::class, 'removePlayer'])->name('admin.remove');
    Route::delete('/admin/players/{player}', [PlayerController::class, 'destroy'])->name('admin.players.destroy');
    Route::delete('/admin/kick-participant/{participant}', [LeagueController::class, 'kickParticipant'])->name('admin.participant.kick');
    Route::post('/admin/primavera-assign', [LeagueController::class, 'assignPrimavera'])->name('admin.primavera.assign');
    Route::post('/admin/primavera-remove', [LeagueController::class, 'removePrimavera'])->name('admin.primavera.remove');
    Route::post('/buy-player', [MarketController::class, 'buy'])->name('players.buy');
    Route::post('/release-player', [MarketController::class, 'release'])->name('players.release');
    Route::post('/market/update-years', [MarketController::class, 'updateContract'])->name('market.update-years');
    Route::get('/lineup', [LineupController::class, 'index'])->name('lineup.index');
    Route::post('/lineup', [LineupController::class, 'store'])->name('lineup.store');
    Route::post('/leagues/{league}/update-market', [LeagueController::class, 'updateMarket'])->name('leagues.market.update');

    // PROFILO
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/team-name', [ProfileController::class, 'updateTeamName'])->name('profile.team.update');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/leagues/create', [LeagueController::class, 'create'])->name('leagues.create');
    Route::post('/leagues', [LeagueController::class, 'store'])->name('leagues.store');
    Route::get('/leagues/join', [LeagueController::class, 'join'])->name('leagues.join');
    Route::post('/leagues/join', [LeagueController::class, 'joinStore'])->name('leagues.join.store');
    Route::post('/leagues/{league}/toggle-market', [LeagueController::class, 'toggleMarket'])->name('leagues.market.toggle');
// ROTTA TEMPORANEA PER PULIRE IL GRAFICO
   Route::get('/reset-grafico', function () {
    \App\Models\MarketValueHistory::truncate();
    return "Database pulito con successo! Torna in Home.";
    });
    Route::get('/clear-history', function () {
    \App\Models\MarketValueHistory::truncate();
    return "Tutta la cronologia del grafico è stata eliminata. Ora torna in gestione e salva per rigenerare solo il punto G1.";
    });
    
    Route::get('/debug-finanze', function () {
        // Prendiamo la prima lega disponibile per l'analisi
        $lp = \App\Models\LeagueParticipant::first();
        if (!$lp) return ['error' => 'Nessun partecipante trovato'];
        $leagueId = $lp->league_id;
        
        return [
            'benchmark_top25' => \App\Models\RealPlayer::where('role', 'P')->orderBy('quotation', 'desc')->limit(3)->get()->sum('quotation') +
                                 \App\Models\RealPlayer::where('role', 'D')->orderBy('quotation', 'desc')->limit(8)->get()->sum('quotation') +
                                 \App\Models\RealPlayer::where('role', 'C')->orderBy('quotation', 'desc')->limit(8)->get()->sum('quotation') +
                                 \App\Models\RealPlayer::where('role', 'A')->orderBy('quotation', 'desc')->limit(6)->get()->sum('quotation'),
            
            'squadre' => \App\Models\LeagueParticipant::where('league_id', $leagueId)
                ->get(['user_id', 'team_name', 'total_points', 'games_played', 'league_points']),
                
            'storico_valori' => \App\Models\MarketValueHistory::where('league_id', $leagueId)
                ->orderBy('matchday', 'asc')
                ->orderBy('user_id', 'asc')
                ->get(['user_id', 'matchday', 'value'])
        ];
    });
});

require __DIR__.'/auth.php';