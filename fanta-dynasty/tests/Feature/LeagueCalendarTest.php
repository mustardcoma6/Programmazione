<?php

namespace Tests\Feature;

use App\Models\League;
use App\Models\LeagueParticipant;
use App\Models\User;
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

    public function test_cup_is_featured_when_its_round_matches_the_league_fixture(): void
    {
        $date = now('Europe/Rome')->addDays(3)->toDateString();
        $this->actingAs($this->admin)->postJson(route('admin.calendar.publish'), [
            'competition' => 'campionato', 'matches' => [$this->fixture(['match_date' => $date])],
        ])->assertOk();
        $this->postJson(route('admin.calendar.publish'), [
            'competition' => 'champions', 'matches' => [$this->fixture(['phase' => 'Semifinale', 'round' => null])],
        ])->assertOk();

        $fixtures = app(LeagueCalendar::class)->upcoming($this->league, $this->santos->id);
        $this->assertSame('champions', $fixtures['main']['competition']);
        $this->assertSame($date, $fixtures['main']['match_date']);
        $this->assertSame('campionato', $fixtures['league']['competition']);
    }

    public function test_cup_standings_count_only_played_matches_in_each_group(): void
    {
        $this->actingAs($this->admin)->postJson(route('admin.calendar.publish'), [
            'competition' => 'europa',
            'matches' => [
                $this->fixture(['group_name' => 'Girone A', 'home_score' => 2, 'away_score' => 0]),
                $this->fixture(['phase' => 'Giornata 16', 'group_name' => 'Girone A']),
            ],
        ])->assertOk();
        $calendar = app(LeagueCalendar::class);
        $table = $calendar->cupTables($calendar->fixtures($this->league))['Girone A'];

        $this->assertSame($this->santos->id, $table[0]['id']);
        $this->assertSame(1, $table[0]['played']);
        $this->assertSame(3, $table[0]['points']);
        $this->assertSame(2, $table[0]['difference']);
    }
}
