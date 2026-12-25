<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_people_land_on_their_dashboard_and_admins_on_the_requests(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => strtoupper($user->email), 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $admin = User::factory()->admin()->create();
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin/requests');
    }

    public function test_a_wrong_password_is_refused_and_repeated_tries_are_slowed(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $try) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_the_command_creates_an_admin(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Email', 'Boss@Example.com')
            ->expectsQuestion('Name', 'Boss')
            ->expectsQuestion('Password', 'long-enough')
            ->assertSuccessful();

        $admin = User::sole();
        $this->assertTrue($admin->is_admin);
        $this->assertSame('boss@example.com', $admin->email);
        $this->assertTrue(Hash::check('long-enough', $admin->password));
    }

    public function test_the_command_can_promote_an_existing_account(): void
    {
        $user = User::factory()->create(['name' => 'Sara']);

        $this->artisan('admin:create')
            ->expectsQuestion('Email', $user->email)
            ->expectsConfirmation('Sara already has an account with this email. Make it an admin?', 'yes')
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->is_admin);
    }
}
