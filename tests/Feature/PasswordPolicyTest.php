<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_rejects_passwords_that_do_not_meet_the_policy(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'Weak Password User',
            'email' => 'weak-password@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => User::ROLE_PLAYER,
        ])->assertRedirect('/register')->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', [
            'email' => 'weak-password@example.com',
        ]);
    }

    public function test_policy_requires_ten_characters_and_a_real_symbol(): void
    {
        foreach ([
            'short-password@example.com' => 'Strong12!',
            'missing-symbol@example.com' => 'StrongPass123',
        ] as $email => $password) {
            $this->from('/register')->post('/register', [
                'name' => 'Password Policy User',
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $password,
                'role' => User::ROLE_PLAYER,
            ])->assertRedirect('/register')->assertSessionHasErrors('password');
        }

        $this->post('/register', [
            'name' => 'Valid Password User',
            'email' => 'valid-password@example.com',
            'password' => 'Strong123!',
            'password_confirmation' => 'Strong123!',
            'role' => User::ROLE_PLAYER,
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', [
            'email' => 'valid-password@example.com',
            'role' => User::ROLE_PLAYER,
        ]);
    }

    public function test_users_can_change_to_a_policy_compliant_password_from_their_profile(): void
    {
        $user = User::factory()->create([
            'password' => 'CurrentPass123!',
        ]);

        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('<profile', false);

        $this->actingAs($user)
            ->patchJson('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'current_password' => 'CurrentPass123!',
                'new_password' => 'password123',
                'new_password_confirmation' => 'password123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('new_password');

        $this->assertTrue(Hash::check('CurrentPass123!', $user->fresh()->password));

        $this->patchJson('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'current_password' => 'CurrentPass123!',
            'new_password' => 'StrongPass123!',
            'new_password_confirmation' => 'StrongPass123!',
        ])->assertOk();

        $this->assertTrue(Hash::check('StrongPass123!', $user->fresh()->password));
    }
}
