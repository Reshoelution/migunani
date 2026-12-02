<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_user_is_redirected_to_pending_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('pending'));
    }

    public function test_approved_user_can_open_dashboard(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_DISETUJUI]);
        $token = Str::random(64);

        $user->devices()->create([
            'token_hash' => hash('sha256', $token),
            'name' => 'Chrome di Windows',
            'status' => UserDevice::STATUS_DISETUJUI,
        ]);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_admin_can_open_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_DISETUJUI,
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_rejected_user_sees_rejected_message(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_DITOLAK]);

        $this->actingAs($user)
            ->get(route('pending'))
            ->assertSee(__('pending.title_rejected'));
    }

    public function test_approved_user_is_sent_from_pending_to_dashboard(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_DISETUJUI]);

        $this->actingAs($user)
            ->get(route('pending'))
            ->assertRedirect(route('dashboard'));
    }
}
