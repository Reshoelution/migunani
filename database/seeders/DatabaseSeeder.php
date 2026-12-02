<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => config('app.admin.email')]);

        $admin->forceFill([
            'name' => 'Admin',
            'password' => config('app.admin.password'),
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_DISETUJUI,
            'locale' => 'id',
            'email_verified_at' => now(),
        ])->save();

        $this->command?->info('Akun admin: '.config('app.admin.email'));

        $this->call(MaterialSeeder::class);
    }
}
