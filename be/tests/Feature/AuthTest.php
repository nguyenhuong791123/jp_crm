<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_login_returns_token(): void
    {
        $user = User::factory()->create(['role' => 'system_admin', 'status' => 'active']);

        $response = $this->postJson('/api/auth/demo', ['role' => 'system_admin']);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure(['data' => ['token', 'user']]);
    }

    public function test_demo_login_invalid_role(): void
    {
        $response = $this->postJson('/api/auth/demo', ['role' => 'superuser']);
        $response->assertStatus(422);
    }

    public function test_me_requires_auth(): void
    {
        $response = $this->getJson('/api/auth/me');
        $response->assertStatus(401);
    }

    public function test_me_returns_user(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $response = $this->withToken('demo_token_' . $user->id)->getJson('/api/auth/me');
        $response->assertStatus(200)->assertJsonPath('data.id', $user->id);
    }

    public function test_health_ready(): void
    {
        $response = $this->getJson('/api/health/ready');
        $response->assertStatus(200)->assertJsonPath('status', 'ok');
    }
}