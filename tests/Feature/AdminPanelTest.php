<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_admin_panel(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_DISETUJUI,
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();
    }

    public function test_admin_can_open_user_management_page(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_DISETUJUI,
        ]);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk();
    }

    public function test_admin_can_open_device_management_page(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_DISETUJUI,
        ]);

        $student = User::factory()->create(['status' => User::STATUS_DISETUJUI]);
        $student->devices()->create([
            'token_hash' => hash('sha256', 'token'),
            'name' => 'Chrome di Windows',
            'status' => UserDevice::STATUS_MENUNGGU,
        ]);

        $this->actingAs($admin)
            ->get('/admin/user-devices')
            ->assertOk();
    }

    public function test_student_cannot_open_admin_panel(): void
    {
        $student = User::factory()->create(['status' => User::STATUS_DISETUJUI]);

        $this->actingAs($student)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')
            ->assertRedirect(route('filament.admin.auth.login'));
    }
}
