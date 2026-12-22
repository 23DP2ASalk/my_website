<?php

namespace Tests\Feature;

use App\Models\Statistic;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamStatisticsAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_players_only_see_their_own_statistics(): void
    {
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $teammate = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $this->createStatistic($player, 'player-note');
        $this->createStatistic($teammate, 'teammate-note');

        $this->actingAs($player)
            ->get('/statistics')
            ->assertOk()
            ->assertSee('player-note')
            ->assertDontSee('teammate-note');
    }

    public function test_coaches_only_see_statistics_for_their_teams(): void
    {
        $coach = User::factory()->create(['role' => User::ROLE_COACH]);
        $team = Team::create([
            'name' => 'Blue Team',
            'created_by' => User::factory()->create(['role' => User::ROLE_ANALYZER])->id,
            'sport_type' => 'Basketball',
        ]);
        $team->members()->attach($coach);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $team->members()->attach($player);

        $otherPlayer = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $this->createStatistic($player, 'team-note', $team);
        $this->createStatistic($otherPlayer, 'other-team-note');

        $this->actingAs($coach)
            ->get('/statistics')
            ->assertOk()
            ->assertSee('team-note')
            ->assertDontSee('other-team-note');
    }

    public function test_managers_receive_team_scoped_analytics_and_exports(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $analyzer = User::factory()->create(['role' => User::ROLE_ANALYZER]);
        $team = Team::create([
            'name' => 'Manager Team',
            'created_by' => $analyzer->id,
            'sport_type' => 'Basketball',
        ]);
        $team->members()->attach($manager);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $team->members()->attach($player);

        $this->createStatistic($player, 'visible-team-stat', $team);
        $otherPlayer = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $this->createStatistic($otherPlayer, 'hidden-team-stat');

        $this->actingAs($manager)->get('/analytics')->assertOk();

        $this->get('/exports/json')
            ->assertOk()
            ->assertSee('visible-team-stat')
            ->assertDontSee('hidden-team-stat');
    }

    public function test_analyzers_can_create_statistics_only_for_players_in_their_teams(): void
    {
        $analyzer = User::factory()->create(['role' => User::ROLE_ANALYZER]);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $team = Team::create([
            'name' => 'Team One',
            'created_by' => $analyzer->id,
            'sport_type' => 'Basketball',
        ]);
        $team->members()->attach([$analyzer->id, $player->id]);

        $this->actingAs($analyzer)
            ->post('/statistics', [
                'team_id' => $team->id,
                'user_id' => $player->id,
                'sport_type' => 'Football',
                'game_date' => '2026-12-01',
                'points' => 12,
            ])
            ->assertRedirect('/statistics');

        $this->assertDatabaseHas('statistics', [
            'team_id' => $team->id,
            'user_id' => $player->id,
            'sport_type' => 'Basketball',
            'points' => 12,
        ]);

        $otherAnalyzer = User::factory()->create(['role' => User::ROLE_ANALYZER]);
        $otherTeam = Team::create([
            'name' => 'Team Two',
            'created_by' => $otherAnalyzer->id,
            'sport_type' => 'Volleyball',
        ]);
        $otherPlayer = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $otherTeam->members()->attach([$analyzer->id, $otherPlayer->id]);

        $this->get('/statistics/create')
            ->assertOk()
            ->assertSee('Team One')
            ->assertDontSee('Team Two');

        $this->actingAs($analyzer)
            ->post('/statistics', [
                'team_id' => $otherTeam->id,
                'user_id' => $otherPlayer->id,
                'sport_type' => 'Basketball',
                'game_date' => '2026-12-02',
                'points' => 15,
            ])
            ->assertSessionHasErrors(['team_id']);
    }

    public function test_analyzer_can_assign_a_legacy_player_statistic_to_a_team(): void
    {
        $analyzer = User::factory()->create(['role' => User::ROLE_ANALYZER]);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $team = Team::create([
            'name' => 'Legacy Team',
            'created_by' => $analyzer->id,
            'sport_type' => 'Basketball',
        ]);
        $team->members()->attach([$analyzer->id, $player->id]);
        $statistic = $this->createStatistic($player, 'legacy-note');

        $this->actingAs($analyzer)
            ->get('/statistics')
            ->assertOk()
            ->assertSee('legacy-note');

        $this->put("/statistics/{$statistic->id}", [
            'team_id' => $team->id,
            'user_id' => $player->id,
            'sport_type' => 'Basketball',
            'game_date' => '2026-12-01',
            'points' => 10,
            'notes' => 'legacy-note',
        ])->assertRedirect('/statistics');

        $this->assertDatabaseHas('statistics', [
            'id' => $statistic->id,
            'team_id' => $team->id,
        ]);
    }

    public function test_analyzers_can_manage_team_members_but_other_roles_cannot(): void
    {
        $analyzer = User::factory()->create(['role' => User::ROLE_ANALYZER]);
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);

        $this->actingAs($analyzer)->get('/teams')->assertOk();
        $this->post('/teams', [
            'name' => 'Team Alpha',
            'sport_type' => 'Basketball',
        ])->assertRedirect('/teams');

        $team = Team::where('name', 'Team Alpha')->firstOrFail();
        $this->assertSame('Basketball', $team->sport_type);
        $this->actingAs($player)
            ->post("/teams/{$team->id}/join-requests")
            ->assertRedirect('/teams');
        $joinRequest = $team->joinRequests()->where('user_id', $player->id)->firstOrFail();
        $this->assertFalse($team->members()->whereKey($player->id)->exists());

        $this->actingAs($analyzer)
            ->patch("/teams/{$team->id}/join-requests/{$joinRequest->id}", ['decision' => 'approved'])
            ->assertRedirect('/teams');
        $this->assertTrue($team->members()->whereKey($player->id)->exists());

        $coach = User::factory()->create(['role' => User::ROLE_COACH]);
        $this->actingAs($coach)
            ->post("/teams/{$team->id}/join-requests")
            ->assertRedirect('/teams');
        $coachRequest = $team->joinRequests()->where('user_id', $coach->id)->firstOrFail();

        $otherAnalyzer = User::factory()->create(['role' => User::ROLE_ANALYZER]);
        $this->actingAs($otherAnalyzer)
            ->patch("/teams/{$team->id}/join-requests/{$coachRequest->id}", ['decision' => 'approved'])
            ->assertForbidden();

        $this->actingAs($analyzer)
            ->patch("/teams/{$team->id}/join-requests/{$coachRequest->id}", ['decision' => 'rejected'])
            ->assertRedirect('/teams');
        $this->assertFalse($team->members()->whereKey($coach->id)->exists());

        $this->actingAs($player)->get('/teams')->assertOk();
    }

    public function test_analyzer_must_choose_a_sport_when_creating_a_team(): void
    {
        $analyzer = User::factory()->create(['role' => User::ROLE_ANALYZER]);

        $this->actingAs($analyzer)
            ->post('/teams', ['name' => 'Unspecified Team'])
            ->assertSessionHasErrors('sport_type');

        $this->assertDatabaseMissing('teams', ['name' => 'Unspecified Team']);
    }

    public function test_analyzer_can_create_teams_with_expanded_sport_types(): void
    {
        $analyzer = User::factory()->create(['role' => User::ROLE_ANALYZER]);

        $this->actingAs($analyzer)
            ->post('/teams', ['name' => 'Floorball Team', 'sport_type' => 'Floorball'])
            ->assertRedirect('/teams');

        $this->actingAs($analyzer)
            ->post('/teams', ['name' => 'Ice Hockey Team', 'sport_type' => 'IceHockey'])
            ->assertRedirect('/teams');

        $this->assertDatabaseHas('teams', [
            'name' => 'Floorball Team',
            'sport_type' => 'Floorball',
        ]);
        $this->assertDatabaseHas('teams', [
            'name' => 'Ice Hockey Team',
            'sport_type' => 'IceHockey',
        ]);
    }

    public function test_analyzer_can_set_the_sport_for_a_legacy_team(): void
    {
        $analyzer = User::factory()->create(['role' => User::ROLE_ANALYZER]);
        $team = Team::create([
            'name' => 'Legacy Team',
            'created_by' => $analyzer->id,
        ]);
        $team->members()->attach($analyzer->id);

        $this->actingAs($analyzer)
            ->patch("/teams/{$team->id}/sport-type", ['sport_type' => 'Football'])
            ->assertRedirect('/teams');

        $this->assertDatabaseHas('teams', [
            'id' => $team->id,
            'sport_type' => 'Football',
        ]);
    }

    public function test_unregistered_player_can_join_with_a_single_use_team_invitation(): void
    {
        $analyzer = User::factory()->create(['role' => User::ROLE_ANALYZER]);
        $team = Team::create([
            'name' => 'Invite Team',
            'created_by' => $analyzer->id,
            'sport_type' => 'Basketball',
        ]);
        $team->members()->attach($analyzer->id);

        $this->actingAs($analyzer)
            ->post("/teams/{$team->id}/invitations", ['player_name' => 'Future Player'])
            ->assertRedirect('/teams')
            ->assertSessionHas('teamInviteUrl');

        $query = [];
        parse_str(parse_url(session('teamInviteUrl'), PHP_URL_QUERY), $query);
        $token = $query['invite'];

        $this->get('/register?invite=' . $token)
            ->assertOk()
            ->assertSee('Invite Team')
            ->assertSee('Future Player');

        $this->post('/register', [
            'name' => 'Registered Player',
            'email' => 'future-player@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'role' => 'coach',
            'team_invitation' => $token,
        ])->assertRedirect('/dashboard');

        $player = User::where('email', 'future-player@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_PLAYER, $player->role);
        $this->assertTrue($team->members()->whereKey($player->id)->exists());
        $this->assertDatabaseHas('team_invitations', [
            'team_id' => $team->id,
            'player_name' => 'Future Player',
            'status' => TeamInvitation::STATUS_ACCEPTED,
            'accepted_by' => $player->id,
        ]);

        $this->post('/register', [
            'name' => 'Second Player',
            'email' => 'second-player@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'team_invitation' => $token,
        ])->assertSessionHasErrors('team_invitation');

        $this->assertDatabaseMissing('users', ['email' => 'second-player@example.com']);
    }

    public function test_analyzer_can_revoke_an_unused_team_invitation(): void
    {
        $analyzer = User::factory()->create(['role' => User::ROLE_ANALYZER]);
        $team = Team::create([
            'name' => 'Revocable Invite Team',
            'created_by' => $analyzer->id,
            'sport_type' => 'Football',
        ]);
        $team->members()->attach($analyzer->id);
        $invitation = TeamInvitation::create([
            'team_id' => $team->id,
            'invited_by' => $analyzer->id,
            'player_name' => 'Invitee',
            'token_hash' => hash('sha256', 'one-time-token'),
        ]);

        $this->actingAs($analyzer)
            ->delete("/teams/{$team->id}/invitations/{$invitation->id}")
            ->assertRedirect('/teams');

        $this->assertDatabaseHas('team_invitations', [
            'id' => $invitation->id,
            'status' => TeamInvitation::STATUS_REVOKED,
        ]);
    }

    public function test_non_analyzers_and_admins_cannot_manage_or_view_statistics(): void
    {
        foreach ([User::ROLE_PLAYER, User::ROLE_COACH, User::ROLE_MANAGER] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get('/statistics/create')
                ->assertForbidden();
            $this->post('/statistics', [
                'team_id' => 1,
                'user_id' => 1,
                'sport_type' => 'Basketball',
                'game_date' => '2026-12-01',
            ])->assertForbidden();
        }

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_admin' => true,
        ]);
        $this->actingAs($admin)->get('/statistics')->assertForbidden();
        $this->get('/analytics')->assertForbidden();
        $this->get('/exports')->assertForbidden();
    }

    public function test_admin_dashboard_does_not_show_statistic_aggregates(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_admin' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertDontSee('Statistikas pēc Sporta')
            ->assertDontSee('Statistikas Skaits');

        $this->get('/admin/users')
            ->assertOk()
            ->assertDontSee('Statistikas Skaits');
    }

    private function createStatistic(User $player, string $notes, ?Team $team = null): Statistic
    {
        return Statistic::create([
            'user_id' => $player->id,
            'team_id' => $team?->id,
            'sport_type' => 'Basketball',
            'game_date' => '2026-12-01',
            'points' => 10,
            'notes' => $notes,
        ]);
    }
}
