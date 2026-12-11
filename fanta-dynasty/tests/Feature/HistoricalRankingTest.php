<?php

namespace Tests\Feature;

use App\Models\FantasyCupSetting;
use App\Models\FantasyRoundScore;
use App\Models\League;
use App\Models\LeagueParticipant;
use App\Models\User;
use App\Services\FormulaUno;
use App\Services\HistoricalRanking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoricalRankingTest extends TestCase
{
    use RefreshDatabase;

    private function participant(League $league, User $user, string $name): LeagueParticipant
    {
        return LeagueParticipant::create([
            'league_id' => $league->id, 'user_id' => $user->id, 'team_name' => $name, 'remaining_budget' => 100,
        ]);
    }

    private function cupDraw(array $ids, ?int $winner): array
    {
        return [
            'semifinals' => [
                ['first_id' => $ids[0], 'second_id' => $ids[3], 'winner' => $ids[0]],
                ['first_id' => $ids[1], 'second_id' => $ids[2], 'winner' => $ids[1]],
            ],
            'final' => ['first_id' => $ids[0], 'second_id' => $ids[1], 'winner' => $winner],
        ];
    }

    public function test_bonuses_accumulate_from_confirmed_cup_results_and_follow_corrections(): void
    {
        $admin = User::factory()->create();
        $league = League::create(['admin_id' => $admin->id, 'name' => 'Ranking', 'invite_code' => 'RANKTEST']);
        $ids = [];
        for ($position = 0; $position < 10; $position++) {
            $ids[] = $this->participant($league, $position === 0 ? $admin : User::factory()->create(), "Squadra {$position}")->id;
        }
        $champions = array_slice($ids, 0, 5);
        $europa = array_slice($ids, 5);
        $setting = FantasyCupSetting::create([
            'league_id' => $league->id, 'champions_teams' => $champions, 'europa_teams' => $europa,
        ]);
        $ranking = app(HistoricalRanking::class);
        $rows = fn () => $ranking->rows($league)->keyBy('id');

        $this->assertSame(2, $rows()[$ids[0]]['points']);
        $this->assertSame(1, $rows()[$ids[5]]['points']);
        $this->assertArrayNotHasKey('coppa', $rows()[$ids[0]]['bonuses']);

        foreach ([...FormulaUno::EUROPEAN_ROUNDS, ...FormulaUno::ITALIAN_ROUNDS] as $round) {
            foreach ($ids as $position => $id) {
                FantasyRoundScore::create([
                    'league_id' => $league->id, 'participant_id' => $id,
                    'series_round' => $round, 'fantasy_score' => 90 - $position,
                ]);
            }
        }

        $setting->update([
            'champions_draw' => $this->cupDraw($champions, null),
            'europa_draw' => $this->cupDraw($europa, null),
        ]);
        $this->assertSame(['champions' => 4, 'coppa' => 1], $rows()[$ids[0]]['bonuses']);
        $this->assertSame(2, $rows()[$ids[5]]['points']);

        $setting->update([
            'champions_draw' => $this->cupDraw($champions, $ids[0]),
            'europa_draw' => $this->cupDraw($europa, $ids[5]),
        ]);
        $final = $rows();
        $this->assertSame(['champions' => 7, 'coppa' => 1], $final[$ids[0]]['bonuses']);
        $this->assertSame(6, $final[$ids[1]]['points']);
        $this->assertSame(4, $final[$ids[5]]['points']);
        $this->assertSame(3, $final[$ids[6]]['points']);
        $this->assertSame(2, $final[$ids[4]]['points']);
        $this->assertSame(1, $final[$ids[9]]['points']);
        $this->assertSame($final->all(), $rows()->all());

        $setting->update(['champions_draw' => $this->cupDraw($champions, $ids[1])]);
        $this->assertSame(7, $rows()[$ids[0]]['points']); // Runner-up plus the Coppa Italia win.
        $this->assertSame(7, $rows()[$ids[1]]['points']);

        FantasyRoundScore::where('league_id', $league->id)->where('series_round', 38)->delete();
        $this->assertArrayNotHasKey('coppa', $rows()[$ids[0]]['bonuses']);
        $this->assertSame(6, $rows()[$ids[0]]['points']);
    }

    public function test_cup_qualifications_record_positions_only_if_the_order_changes(): void
    {
        $admin = User::factory()->create();
        $league = League::create(['admin_id' => $admin->id, 'name' => 'Ranking', 'invite_code' => 'RANKMOVE']);
        $ids = [];
        for ($position = 0; $position < 5; $position++) {
            $ids[] = $this->participant($league, $position === 0 ? $admin : User::factory()->create(), "Squadra {$position}")->id;
        }
        $this->participant($league, User::factory()->create(), 'Squadra precedente')
            ->forceFill(['ranking_base_points' => 1])->save();

        $rows = fn () => app(HistoricalRanking::class)->rows($league);
        $this->assertSame([0, 0, 0, 0, 0, 0], $rows()->pluck('movement')->all());
        $payload = ['champions_teams' => $ids, 'europa_teams' => []];
        $this->actingAs($admin)->postJson(route('admin.cups.settings'), $payload)->assertOk();
        $this->assertSame([1, 1, 1, 1, 1, -5], $rows()->pluck('movement')->all());

        $this->postJson(route('admin.cups.settings'), $payload)->assertOk();
        $this->postJson(route('admin.cups.scores'), [
            'series_round' => 17, 'scores' => [['id' => $ids[0], 'fantasy_score' => 85]],
        ])->assertOk();
        $this->assertSame([1, 1, 1, 1, 1, -5], $rows()->pluck('movement')->all());
    }

    public function test_admin_adjustments_are_league_scoped_and_update_the_public_ranking(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $outsider = User::factory()->create();
        $league = League::create(['admin_id' => $admin->id, 'name' => 'Ranking', 'invite_code' => 'RANKADM']);
        $other = League::create(['admin_id' => $outsider->id, 'name' => 'Altra', 'invite_code' => 'RANKEXT']);
        $first = $this->participant($league, $admin, 'Santos');
        $second = $this->participant($league, $member, 'Botafogo');
        $foreign = $this->participant($other, $outsider, 'Santos');
        $first->forceFill(['ranking_base_points' => 49])->save();
        $second->forceFill(['ranking_base_points' => 44])->save();
        $payload = ['adjustments' => [['id' => $first->id, 'points' => -5], ['id' => $second->id, 'points' => 3]]];

        $this->actingAs($member)->get(route('admin.rankings.edit'))->assertForbidden();
        $this->patch(route('admin.rankings.update'), $payload)->assertForbidden();
        $this->actingAs($admin)->get(route('admin.rankings.edit'))
            ->assertInertia(fn ($page) => $page->component('Admin/Ranking')->where('ranking.0.points', 49));
        $this->from(route('admin.rankings.edit'))->patch(route('admin.rankings.update'), [
            'adjustments' => [...$payload['adjustments'], ['id' => $foreign->id, 'points' => 10]],
        ])->assertRedirect(route('admin.rankings.edit'))->assertSessionHasErrors('adjustments.2.id');
        $this->assertDatabaseHas('league_participants', ['id' => $first->id, 'ranking_adjustment' => 0]);

        $this->patch(route('admin.rankings.update'), $payload)->assertRedirect(route('admin.rankings.edit'));
        $this->patch(route('admin.rankings.update'), $payload)->assertRedirect(route('admin.rankings.edit'));
        $this->get(route('league.ranking'))->assertInertia(fn ($page) => $page->component('Lega/Ranking')
            ->where('ranking.0.id', $second->id)->where('ranking.0.points', 47)->where('ranking.0.movement', 1)
            ->where('ranking.1.id', $first->id)->where('ranking.1.points', 44)->where('ranking.1.movement', -1));
        $this->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('stats.generalRank', 2));

        $this->patch(route('admin.rankings.update'), ['adjustments' => [['id' => $first->id, 'points' => 0]]])
            ->assertRedirect(route('admin.rankings.edit'));
        $this->assertDatabaseHas('league_participants', ['id' => $first->id, 'ranking_adjustment' => 0]);
        $this->assertDatabaseHas('league_participants', ['id' => $second->id, 'ranking_adjustment' => 3]);
        $this->get(route('league.ranking'))->assertInertia(fn ($page) => $page
            ->where('ranking.0.id', $first->id)->where('ranking.0.movement', 1)
            ->where('ranking.1.id', $second->id)->where('ranking.1.movement', -1));
    }
}
