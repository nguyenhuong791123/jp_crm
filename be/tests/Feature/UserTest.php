<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

class UserTest extends TestCase
{
    use RefreshDatabase;

    private function sysAdmin(): User
    {
        return User::factory()->create(['role' => 'system_admin', 'status' => 'active']);
    }

    public function test_invite_user(): void
    {
        $admin = $this->sysAdmin();
        $payload = [
            'last_name_kanji' => '荒木',
            'first_name_kanji' => '誠',
            'last_name_kana' => 'アラキ',
            'first_name_kana' => 'マコト',
            'email' => 'araki@jprep.co.jp',
            'branch_id' => '渋谷校',
            'role_id' => 'staff',
            'invite_timing' => 'now',
            'locale' => 'ja',
            'timezone' => 'Asia/Tokyo',
            'idempotency_key' => Str::uuid()->toString(),
        ];

        $this->withToken('demo_token_' . $admin->id)
            ->postJson('/api/users/invite', $payload)
            ->assertStatus(201)
            ->assertJsonPath('status', 'ok');

        $this->assertDatabaseHas('users', ['email' => 'araki@jprep.co.jp']);
    }

    public function test_cannot_invite_higher_role(): void
    {
        $branchAdmin = User::factory()->create(['role' => 'branch_admin', 'status' => 'active']);
        $payload = [
            'last_name_kanji' => '上司',
            'first_name_kanji' => '太郎',
            'last_name_kana' => 'ジョウシ',
            'first_name_kana' => 'タロウ',
            'email' => 'boss@jprep.co.jp',
            'branch_id' => '渋谷校',
            'role_id' => 'system_admin', // より上位ロール
            'invite_timing' => 'now',
            'locale' => 'ja',
            'timezone' => 'Asia/Tokyo',
            'idempotency_key' => Str::uuid()->toString(),
        ];

        $this->withToken('demo_token_' . $branchAdmin->id)
            ->postJson('/api/users/invite', $payload)
            ->assertStatus(403);
    }

    public function test_state_version_conflict_on_update(): void
    {
        $admin = $this->sysAdmin();
        $user = User::factory()->create(['state_version' => 10]);

        $this->withToken('demo_token_' . $admin->id)
            ->putJson('/api/users/' . $user->id, ['state_version' => 5, 'job_title' => 'マネージャー'])
            ->assertStatus(409);
    }

    public function test_cannot_delete_last_admin(): void
    {
        $admin = $this->sysAdmin();

        $this->withToken('demo_token_' . $admin->id)
            ->deleteJson('/api/users/' . $admin->id, ['state_version' => $admin->state_version])
            ->assertStatus(422);
    }

    public function test_staff_cannot_access_user_management(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'status' => 'active']);

        $this->withToken('demo_token_' . $staff->id)
            ->getJson('/api/users')
            ->assertStatus(403);
    }
}