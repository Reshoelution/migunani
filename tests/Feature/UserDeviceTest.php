<?php

namespace Tests\Feature;

use App\Filament\Resources\UserDevices\Pages\ManageUserDevices;
use App\Models\User;
use App\Models\UserDevice;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class UserDeviceTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_device_is_pending_and_user_is_redirected(): void
    {
        $user = $this->approvedStudent();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertRedirect(route('device.pending'));
        $response->assertCookie(UserDevice::COOKIE);
        $this->assertDatabaseHas('user_devices', [
            'user_id' => $user->id,
            'status' => UserDevice::STATUS_MENUNGGU,
        ]);
    }

    public function test_same_device_cookie_is_not_registered_twice(): void
    {
        $user = $this->approvedStudent();

        $first = $this->actingAs($user)->get('/dashboard');
        $token = $first->getCookie(UserDevice::COOKIE)->getValue();

        $this->withCookie(UserDevice::COOKIE, $token)
            ->get('/dashboard')
            ->assertRedirect(route('device.pending'));

        $this->assertDatabaseCount('user_devices', 1);
    }

    public function test_approved_device_can_open_dashboard(): void
    {
        $user = $this->approvedStudent();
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

    public function test_pending_device_cannot_open_dashboard(): void
    {
        $user = $this->approvedStudent();
        $token = Str::random(64);

        $user->devices()->create([
            'token_hash' => hash('sha256', $token),
            'name' => 'Chrome di Windows',
            'status' => UserDevice::STATUS_MENUNGGU,
        ]);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get('/dashboard')
            ->assertRedirect(route('device.pending'));
    }

    public function test_third_device_is_rejected_when_two_are_approved(): void
    {
        $user = $this->approvedStudent();

        foreach ([1, 2] as $number) {
            $user->devices()->create([
                'token_hash' => hash('sha256', 'existing-'.$number),
                'name' => 'Device lama '.$number,
                'status' => UserDevice::STATUS_DISETUJUI,
            ]);
        }

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('device.pending'));

        $this->assertDatabaseHas('user_devices', [
            'user_id' => $user->id,
            'status' => UserDevice::STATUS_DITOLAK,
            'reject_reason' => UserDevice::REJECT_LIMIT,
        ]);
    }

    public function test_limit_message_is_shown_to_rejected_device(): void
    {
        $user = $this->approvedStudent();
        $token = Str::random(64);

        foreach ([1, 2] as $number) {
            $user->devices()->create([
                'token_hash' => hash('sha256', 'existing-'.$number),
                'name' => 'Device lama '.$number,
                'status' => UserDevice::STATUS_DISETUJUI,
            ]);
        }

        $user->devices()->create([
            'token_hash' => hash('sha256', $token),
            'name' => 'Chrome di Windows',
            'status' => UserDevice::STATUS_DITOLAK,
            'reject_reason' => UserDevice::REJECT_LIMIT,
        ]);

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('device.pending'))
            ->assertSee(__('device.message_limit'));
    }

    public function test_limit_rejected_device_is_requeued_after_admin_frees_a_slot(): void
    {
        $user = $this->approvedStudent();
        $token = Str::random(64);

        $oldDevice = $user->devices()->create([
            'token_hash' => hash('sha256', 'existing-1'),
            'name' => 'Device lama 1',
            'status' => UserDevice::STATUS_DISETUJUI,
        ]);
        $user->devices()->create([
            'token_hash' => hash('sha256', 'existing-2'),
            'name' => 'Device lama 2',
            'status' => UserDevice::STATUS_DISETUJUI,
        ]);
        $device = $user->devices()->create([
            'token_hash' => hash('sha256', $token),
            'name' => 'Chrome di Windows',
            'status' => UserDevice::STATUS_DITOLAK,
            'reject_reason' => UserDevice::REJECT_LIMIT,
        ]);

        $oldDevice->delete();

        $this->actingAs($user)
            ->withCookie(UserDevice::COOKIE, $token)
            ->get(route('device.pending'))
            ->assertSee(__('device.title_waiting'));

        $this->assertSame(UserDevice::STATUS_MENUNGGU, $device->fresh()->status);
    }

    public function test_admin_does_not_need_a_device(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_DISETUJUI,
        ]);

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->assertDatabaseCount('user_devices', 0);
    }

    public function test_logout_keeps_device(): void
    {
        $user = $this->approvedStudent();

        $this->actingAs($user)->get('/dashboard');
        $this->post('/logout');

        $this->assertDatabaseCount('user_devices', 1);
    }

    public function test_admin_can_approve_a_pending_device(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_DISETUJUI,
        ]);
        $user = $this->approvedStudent();
        $device = $user->devices()->create([
            'token_hash' => hash('sha256', 'pending'),
            'name' => 'Device baru',
            'status' => UserDevice::STATUS_MENUNGGU,
        ]);

        $this->actingAs($admin);

        Livewire::test(ManageUserDevices::class)
            ->callAction(TestAction::make('approve')->table($device))
            ->assertNotified();

        $this->assertSame(UserDevice::STATUS_DISETUJUI, $device->fresh()->status);
    }

    public function test_admin_cannot_approve_a_third_device(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_DISETUJUI,
        ]);
        $user = $this->approvedStudent();

        foreach ([1, 2] as $number) {
            $user->devices()->create([
                'token_hash' => hash('sha256', 'existing-'.$number),
                'name' => 'Device lama '.$number,
                'status' => UserDevice::STATUS_DISETUJUI,
            ]);
        }

        $pending = $user->devices()->create([
            'token_hash' => hash('sha256', 'pending'),
            'name' => 'Device baru',
            'status' => UserDevice::STATUS_MENUNGGU,
        ]);

        $this->actingAs($admin);

        Livewire::test(ManageUserDevices::class)
            ->callAction(TestAction::make('approve')->table($pending))
            ->assertNotified();

        $this->assertSame(UserDevice::STATUS_MENUNGGU, $pending->fresh()->status);
    }

    private function approvedStudent(): User
    {
        return User::factory()->create(['status' => User::STATUS_DISETUJUI]);
    }
}
