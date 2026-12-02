<?php

namespace Tests\Concerns;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Support\Str;

trait CreatesApprovedStudent
{
    /**
     * Murid yang akun dan device-nya sudah disetujui, plus token cookie device.
     *
     * @return array{0: User, 1: string}
     */
    private function studentWithDevice(): array
    {
        $user = User::factory()->create(['status' => User::STATUS_DISETUJUI]);
        $token = Str::random(64);

        $user->devices()->create([
            'token_hash' => hash('sha256', $token),
            'name' => 'Chrome di Windows',
            'status' => UserDevice::STATUS_DISETUJUI,
        ]);

        return [$user, $token];
    }
}
