<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic test example.
     */
    public function test_the_dashboard_requires_authentication(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_registration_creates_a_private_authenticated_workspace(): void
    {
        $response = $this->post('/register', [
            'name' => 'Kevin Hakizimana',
            'email' => 'kevin@example.test',
            'password' => 'stockpilot-secure-2026',
            'password_confirmation' => 'stockpilot-secure-2026',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'kevin@example.test']);
        $this->actingAs(User::where('email', 'kevin@example.test')->first())->getJson('/api/dashboard')->assertOk()->assertJsonPath('summary.skuCount', 0);
    }
}
