<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyzerRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_analyzer_registration_creates_a_pending_application_without_granting_the_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Stats Analyst',
            'email' => 'analyst@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'role' => 'analyzer',
            'analyzer_description' => 'I have experience recording team statistics.',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertDatabaseHas('users', [
            'email' => 'analyst@example.com',
            'role' => 'player',
            'is_admin' => false,
        ]);
        $this->assertDatabaseHas('analyzer_applications', [
            'user_id' => \App\Models\User::where('email', 'analyst@example.com')->value('id'),
            'description' => 'I have experience recording team statistics.',
            'status' => 'pending',
        ]);
    }

    public function test_only_admin_approval_grants_the_analyzer_role(): void
    {
        $this->post('/register', [
            'name' => 'Stats Analyst',
            'email' => 'analyst@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'role' => 'analyzer',
            'analyzer_description' => 'I have experience recording team statistics.',
        ]);

        $applicant = \App\Models\User::where('email', 'analyst@example.com')->firstOrFail();
        $application = $applicant->analyzerApplications()->firstOrFail();
        $admin = \App\Models\User::factory()->create([
            'role' => \App\Models\User::ROLE_ADMIN,
            'is_admin' => true,
        ]);

        $this->actingAs($admin)
            ->patch("/admin/users/{$applicant->id}/role", ['role' => 'analyzer'])
            ->assertSessionHasErrors('role');
        $this->assertDatabaseHas('users', [
            'id' => $applicant->id,
            'role' => 'player',
        ]);

        $this->actingAs($admin)
            ->patch("/admin/analyzer-applications/{$application->id}", ['decision' => 'approved'])
            ->assertRedirect('/admin/analyzer-applications');

        $this->assertDatabaseHas('users', [
            'id' => $applicant->id,
            'role' => 'analyzer',
        ]);
        $this->assertDatabaseHas('analyzer_applications', [
            'id' => $application->id,
            'status' => 'approved',
            'reviewed_by' => $admin->id,
        ]);
    }

    public function test_analyzer_application_rejection_leaves_the_applicant_a_player(): void
    {
        $this->post('/register', [
            'name' => 'Applicant',
            'email' => 'applicant@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'role' => 'analyzer',
            'analyzer_description' => 'My application.',
        ]);

        $applicant = \App\Models\User::where('email', 'applicant@example.com')->firstOrFail();
        $application = $applicant->analyzerApplications()->firstOrFail();
        $admin = \App\Models\User::factory()->create([
            'role' => \App\Models\User::ROLE_ADMIN,
            'is_admin' => true,
        ]);

        $this->actingAs($admin)
            ->patch("/admin/analyzer-applications/{$application->id}", ['decision' => 'rejected'])
            ->assertRedirect('/admin/analyzer-applications');

        $this->assertDatabaseHas('users', [
            'id' => $applicant->id,
            'role' => 'player',
        ]);
    }

    public function test_registration_assigns_selected_non_analyzer_roles_immediately(): void
    {
        foreach (['player', 'coach', 'manager'] as $role) {
            $this->post('/register', [
                'name' => ucfirst($role),
                'email' => "{$role}@example.com",
                'password' => 'StrongPass123!',
                'password_confirmation' => 'StrongPass123!',
                'role' => $role,
            ])->assertRedirect('/dashboard');

            $this->assertDatabaseHas('users', [
                'email' => "{$role}@example.com",
                'role' => $role,
            ]);
        }
    }

    public function test_analyzer_registration_requires_a_description(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'No Description',
            'email' => 'no-description@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'role' => 'analyzer',
        ])->assertRedirect('/register')->assertSessionHasErrors('analyzer_description');

        $this->assertDatabaseMissing('users', [
            'email' => 'no-description@example.com',
        ]);
    }
}
