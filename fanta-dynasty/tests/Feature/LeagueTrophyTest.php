<?php

namespace Tests\Feature;

use App\Models\FantasyCupSetting;
use App\Models\FantasyRoundScore;
use App\Models\League;
use App\Models\LeagueParticipant;
use App\Models\LeagueTrophy;
use App\Models\User;
use App\Services\FormulaUno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeagueTrophyTest extends TestCase
{
    use RefreshDatabase;

    private function team(League $league, ?User $user = null, string $name = 'Santos'): LeagueParticipant
    {
        return LeagueParticipant::create([
            'league_id' => $league->id, 'user_id' => ($user ?? User::factory()->create())->id,
            'team_name' => $name, 'remaining_budget' => 100,
        ]);
    }

    public function test_admin_confirms_official_results_without_creating_duplicates(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        $league = League::create(['admin_id' => $admin->id, 'name' => 'Ranking', 'invite_code' => 'TROFEI1']);
        $league->forceFill(['trophy_season' => 2026])->save();
        $ids = [];
        for ($position = 0; $position < 10; $position++) {
            $ids[] = $this->team($league, $position === 0 ? $admin : null, "Squadra {$position}")->id;
        }
        LeagueParticipant::whereKey($ids[0])->update(['games_played' => 38, 'league_points' => 80]);
        $champions = array_slice($ids, 0, 5);
        $europa = array_slice($ids, 5);
        $draw = static fn (array $teams) => [
            'semifinals' => [
                ['first_id' => $teams[0], 'second_id' => $teams[3], 'winner' => $teams[0]],
                ['first_id' => $teams[1], 'second_id' => $teams[2], 'winner' => $teams[1]],
            ],
            'final' => ['first_id' => $teams[0], 'second_id' => $teams[1], 'winner' => $teams[0]],
        ];
        FantasyCupSetting::create([
            'league_id' => $league->id, 'champions_teams' => $champions, 'europa_teams' => $europa,
            'champions_draw' => $draw($champions), 'europa_draw' => $draw($europa),
        ]);
        foreach ([...FormulaUno::EUROPEAN_ROUNDS, ...FormulaUno::ITALIAN_ROUNDS] as $round) {
            foreach ($ids as $position => $id) {
                FantasyRoundScore::create([
                    'league_id' => $league->id, 'participant_id' => $id,
                    'series_round' => $round, 'fantasy_score' => 90 - $position,
                ]);
            }
        }

        $this->actingAs($admin)->get(route('admin.trophies.edit'))->assertInertia(fn ($page) => $page
            ->component('Admin/Trofei')->where('candidates.campionato.id', $ids[0])->where('candidates.coppa.id', $ids[0])
            ->where('candidates.champions.id', $ids[0])->where('candidates.europa.id', $ids[5]));
        $this->assertDatabaseCount('league_trophies', 0);
        $this->from(route('admin.trophies.edit'))->post(route('admin.trophies.publish'), [
            'season' => 2026, 'competition' => 'champions', 'winner_id' => $ids[3],
        ])->assertSessionHasErrors('competition');

        foreach (['campionato' => $ids[0], 'coppa' => $ids[0], 'champions' => $ids[0], 'europa' => $ids[5]] as $competition => $winner) {
            $payload = ['season' => 2026, 'competition' => $competition, 'winner_id' => $winner];
            $this->post(route('admin.trophies.publish'), $payload)->assertSessionHasNoErrors();
            $this->post(route('admin.trophies.publish'), $payload)->assertSessionHasNoErrors();
            $this->assertDatabaseHas('league_trophies', ['league_id' => $league->id, ...$payload]);
        }
        $this->assertDatabaseCount('league_trophies', 4);
        $this->get(route('league.trophies'))->assertRedirect(route('societa.trophies'));
        $this->get(route('societa.trophies'))->assertInertia(fn ($page) => $page
            ->component('Societa/Trofei')->has('trophies', 3)->where('teamName', 'Squadra 0'));
    }

    public function test_only_admin_can_assign_titles_in_their_league_and_archive_survives_season_changes(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $otherAdmin = User::factory()->create();
        $league = League::create(['admin_id' => $admin->id, 'name' => 'Ranking', 'invite_code' => 'TROFEI2']);
        $other = League::create(['admin_id' => $otherAdmin->id, 'name' => 'Altra', 'invite_code' => 'TROFEI3']);
        $league->forceFill(['trophy_season' => 2026])->save();
        $santos = $this->team($league, $admin);
        $botafogo = $this->team($league, $member, 'Botafogo');
        $foreign = $this->team($other, $otherAdmin);
        $data = ['season' => 2025, 'competition' => 'campionato', 'winner_id' => $santos->id];

        $this->actingAs($member)->get(route('admin.trophies.edit'))->assertForbidden();
        $this->post(route('admin.trophies.store'), $data)->assertForbidden();
        $this->get(route('societa.trophies'))->assertInertia(fn ($page) => $page
            ->where('teamName', 'Botafogo')->has('trophies', 0));

        $this->actingAs($admin)->from(route('admin.trophies.edit'))->post(route('admin.trophies.store'), [
            ...$data, 'winner_id' => $foreign->id,
        ])->assertSessionHasErrors('winner_id');
        $this->post(route('admin.trophies.store'), $data)->assertSessionHasNoErrors();
        $this->post(route('admin.trophies.store'), [...$data, 'winner_id' => $botafogo->id])
            ->assertSessionHasErrors('competition');

        $trophy = LeagueTrophy::firstOrFail();
        $this->actingAs($otherAdmin)->patch(route('admin.trophies.correct', $trophy->id), ['winner_id' => $foreign->id])->assertNotFound();
        $this->actingAs($admin)->patch(route('admin.trophies.season'), ['season' => 2027])->assertSessionHasNoErrors();
        $this->get(route('societa.trophies'))->assertInertia(fn ($page) => $page->where('trophies.0.season', 2025));
        $this->patch(route('admin.trophies.correct', $trophy->id), ['winner_id' => $botafogo->id])->assertSessionHasNoErrors();
        $this->get(route('societa.trophies'))->assertInertia(fn ($page) => $page->has('trophies', 0));
        $this->actingAs($member)->get(route('societa.trophies'))->assertInertia(fn ($page) => $page
            ->where('trophies.0.season', 2025)->where('trophies.0.competition', 'campionato'));
    }
}
