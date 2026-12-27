<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Guardian;
use Illuminate\Foundation\Testing\RefreshDatabase;

class GuardianTest extends TestCase
{
    use RefreshDatabase;

    private function staffUser(): User
    {
        return User::factory()->create(['role' => 'staff', 'status' => 'active']);
    }

    public function test_list_guardians(): void
    {
        $user = $this->staffUser();
        Guardian::factory()->count(3)->create();
        $this->withToken('demo_token_' . $user->id)
            ->getJson('/api/guardians')
            ->assertStatus(200)
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_create_guardian(): void
    {
        $user = $this->staffUser();
        $response = $this->withToken('demo_token_' . $user->id)
            ->postJson('/api/guardians', [
                'last_name' => '石川',
                'first_name' => '恵美',
                'last_name_kana' => 'イシカワ',
                'first_name_kana' => 'エミ',
                'relationship' => '母',
                'school' => '渋谷校',
                'phone_primary' => '090-3421-8876',
                'email_primary' => 'emi@example.com',
            ]);
        $response->assertStatus(201);
    }

    public function test_update_guardian_conflict(): void
    {
        $user = $this->staffUser();
        $guardian = Guardian::factory()->create(['state_version' => 3]);

        $this->withToken('demo_token_' . $user->id)
            ->putJson('/api/guardians/' . $guardian->id, ['state_version' => 1, 'last_name' => '変更'])
            ->assertStatus(409);
    }
}