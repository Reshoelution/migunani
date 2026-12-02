<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesApprovedStudent;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesApprovedStudent;
    use RefreshDatabase;

    public function test_dashboard_shows_feature_links(): void
    {
        [$user, $token] = $this->studentWithDevice();

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee(route('flashcard.index'), false)
            ->assertSee(route('quiz.index'), false)
            ->assertSee(route('test.index'), false)
            ->assertSee(route('typing.index'), false)
            ->assertSee(route('writing.index'), false)
            ->assertSee(route('history.index'), false);
    }

    public function test_dashboard_shows_admin_link_for_admin(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_DISETUJUI,
        ]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(url('/admin'), false);
    }
}
