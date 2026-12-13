<?php

namespace Tests\Feature;

use App\Models\League;
use App\Models\LeagueParticipant;
use App\Models\User;
use App\Services\FantasyCups;
use App\Services\LeagueCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeagueCalendarTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $member;
    private League $league;
    private LeagueParticipant $santos;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
        $this->member = User::factory()->create();
        $this->league = League::create([
            'name' => 'Brasileirão', 'invite_code' => 'FIXTURES', 'admin_id' => $this->admin->id,
        ]);
        $this->santos = LeagueParticipant::create([
            'league_id' => $this->league->id, 'user_id' => $this->admin->id,
            'team_name' => 'Santos', 'remaining_budget' => 100,
        ]);
        LeagueParticipant::create([
            'league_id' => $this->league->id, 'user_id' => $this->member->id,
            'team_name' => 'Corinthians', 'remaining_budget' => 100,
        ]);
    }

    private function fixture(array $changes = []): array
    {
        return array_replace([
            'home' => 'Santos', 'away' => 'S.C. CORINTHIANS 1910',
            'phase' => 'Giornata 15', 'round' => 15, 'series_round' => 15,
        ], $changes);
    }

    public function test_admin_can_preview_and_reimport_without_creating_duplicates(): void
    {
        $payload = ['competition' => 'campionato', 'matches' => [$this->fixture()]];
        $this->actingAs($this->admin)->postJson(route('admin.calendar.preview'), $payload)
            ->assertOk()->assertJsonPath('matches.0.away', 'Corinthians');
        $this->assertDatabaseCount('league_fixtures', 0);

        $this->postJson(route('admin.calendar.publish'), $payload)->assertOk();
        $payload['matches'][0]['home_score'] = 2;
        $payload['matches'][0]['away_score'] = 0;
        $this->postJson(route('admin.calendar.publish'), $payload)->assertOk();
        $this->assertDatabaseCount('league_fixtures', 1);
        $this->assertDatabaseHas('league_fixtures', ['home_score' => 2, 'away_score' => 0]);

        $payload['matches'][0]['away'] = 'Squadra sconosciuta';
        $this->postJson(route('admin.calendar.publish'), $payload)->assertUnprocessable();
        $this->assertDatabaseCount('league_fixtures', 1);
    }

    public function test_member_cannot_publish_or_preview_imports(): void
    {
        $payload = ['competition' => 'campionato', 'matches' => [$this->fixture()]];
        $this->actingAs($this->member)->postJson(route('admin.calendar.preview'), $payload)->assertForbidden();
        $this->postJson(route('admin.calendar.publish'), $payload)->assertForbidden();
    }

    public function test_calendar_management_has_its_own_admin_page(): void
    {
        $this->withoutVite();
        $this->actingAs($this->admin)->get(route('admin.calendar.edit'))
            ->assertOk()->assertInertia(fn ($page) => $page->component('Admin/CalendarManage'));
        $this->get(route('admin.campionato.edit'))
            ->assertOk()->assertInertia(fn ($page) => $page->component('Admin/CampionatoEdit'));

        $this->actingAs($this->member)->get(route('admin.calendar.edit'))->assertForbidden();
    }

    private function addTeams(int $number): array
    {
        $ids = LeagueParticipant::where('league_id', $this->league->id)->orderBy('id')->pluck('id')->all();
        while (count($ids) < $number) {
            $ids[] = LeagueParticipant::create([
                'league_id' => $this->league->id, 'user_id' => User::factory()->create()->id,
                'team_name' => 'Squadra '.count($ids), 'remaining_budget' => 100,
            ])->id;
        }

        return $ids;
    }

    public function test_cup_is_featured_when_its_round_matches_the_league_fixture(): void
    {
        $date = now('Europe/Rome')->addDays(3)->toDateString();
        $this->actingAs($this->admin)->postJson(route('admin.calendar.publish'), [
            'competition' => 'campionato', 'matches' => [$this->fixture(['match_date' => $date, 'series_round' => 16])],
        ])->assertOk();
        $this->postJson(route('admin.cups.settings'), [
            'champions_teams' => $this->addTeams(5), 'europa_teams' => [],
        ])->assertOk();

        $fixtures = app(LeagueCalendar::class)->upcoming($this->league, $this->santos->id);
        $this->assertSame('champions', $fixtures['main']['competition']);
        $this->assertSame('Fase a gironi · Giornata 1', $fixtures['main']['phase']);
        $this->assertSame(16, $fixtures['main']['series_round']);
        $this->assertSame($date, $fixtures['main']['match_date']);
        $this->assertSame('campionato', $fixtures['league']['competition']);
    }

    public function test_shared_scores_update_standings_and_split_the_italian_prize(): void
    {
        $ids = $this->addTeams(10);
        $this->actingAs($this->admin)->postJson(route('admin.cups.settings'), [
            'champions_teams' => array_slice($ids, 0, 5), 'europa_teams' => array_slice($ids, 5),
        ])->assertOk();

        $teams = LeagueParticipant::where('league_id', $this->league->id)->pluck('team_name', 'id');
        $scores = [];
        foreach ([17, 34] as $round) {
            foreach ($ids as $index => $id) {
                $scores[] = [
                    'series_round' => $round,
                    'team' => $id === $ids[1] ? 'S.C. CORINTHIANS 1910' : $teams[$id],
                    'fantasy_score' => $index < 2 ? 80.5 : 80 - $index,
                ];
            }
        }

        $this->postJson(route('admin.cups.import-scores'), ['scores' => $scores])->assertOk();
        $this->postJson(route('admin.cups.import-scores'), ['scores' => $scores])->assertOk();
        $this->postJson(route('admin.cups.import-scores'), ['scores' => [...$scores, $scores[0]]])->assertUnprocessable();
        $this->assertDatabaseCount('fantasy_round_scores', 20);

        $cups = app(FantasyCups::class)->competitions($this->league);
        $this->assertSame(range(16, 25), array_keys($cups['champions']['days']));
        $this->assertSame(range(16, 25), array_keys($cups['europa']['days']));
        $this->assertSame(range(34, 38), array_keys($cups['coppa']['days']));
        $fixtures = app(LeagueCalendar::class)->fixtures($this->league);
        $lastRound = $fixtures->firstWhere('id', 'champions-25-'.$this->santos->id);
        $this->assertSame('Fase a gironi · Giornata 10', $lastRound['phase']);
        $lastEuropaRound = $fixtures->firstWhere('id', 'europa-25-'.$ids[5]);
        $this->assertSame('Fase a gironi · Giornata 10', $lastEuropaRound['phase']);
        $this->assertSame([10, 10, 9], array_slice(array_column($cups['champions']['days'][17]['rows'], 'points'), 0, 3));
        $this->assertSame([10, 10, 8], array_slice(array_column($cups['coppa']['days'][34]['rows'], 'points'), 0, 3));
        $this->assertSame([1700, 1700, 0], array_slice(array_column($cups['coppa']['days'][34]['rows'], 'prize_cents'), 0, 3));
        $this->assertNull($cups['coppa']['winner']);
        $this->assertSame('pending', $cups['coppa']['days'][35]['status']);

        $this->actingAs($this->member)->postJson(route('admin.cups.import-scores'), ['scores' => $scores])->assertForbidden();
    }

    public function test_official_semifinal_results_set_finalists_and_keep_the_final_on_round_34(): void
    {
        $ids = $this->addTeams(5);
        $this->actingAs($this->admin)->postJson(route('admin.cups.settings'), [
            'champions_teams' => $ids, 'europa_teams' => [],
        ])->assertOk();
        foreach (range(16, 25) as $round) {
            $scores = [];
            foreach ($ids as $index => $id) {
                $scores[] = ['id' => $id, 'fantasy_score' => 90 - $index];
            }
            $this->postJson(route('admin.cups.scores'), ['series_round' => $round, 'scores' => $scores])->assertOk();
        }
        $draw = [
            'competition' => 'champions',
            'semifinals' => [
                ['first_id' => $ids[0], 'second_id' => $ids[2], 'winner' => $ids[2]],
                ['first_id' => $ids[1], 'second_id' => $ids[3], 'winner' => $ids[1]],
            ],
        ];
        $this->postJson(route('admin.cups.draw'), $draw)->assertOk();
        $draw['final'] = [
            'first_id' => $ids[2], 'second_id' => $ids[1], 'winner' => $ids[2],
            'legs' => [34 => ['first_score' => 2, 'second_score' => 1]],
        ];
        $this->postJson(route('admin.cups.draw'), $draw)->assertOk();
        $cup = app(FantasyCups::class)->competitions($this->league)['champions'];
        $this->assertSame(array_slice($ids, 0, 4), $cup['playoffs']['qualified']);
        $this->assertSame($ids[2], $cup['playoffs']['final']['winner']);
        $final = app(LeagueCalendar::class)->fixtures($this->league)->firstWhere('phase', 'Finale');
        $this->assertSame(34, $final['series_round']);
        $this->assertTrue($final['played']);
    }
}
