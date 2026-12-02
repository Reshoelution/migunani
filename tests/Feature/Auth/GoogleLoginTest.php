<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\NewUserRegistered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_redirect_sends_user_to_google(): void
    {
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')
            ->once()
            ->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get(route('google.redirect'))
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth');
    }

    public function test_google_redirect_shows_error_when_not_configured(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.google.redirect' => null,
        ]);

        $this->get(route('google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
    }

    public function test_google_callback_creates_pending_student(): void
    {
        Notification::fake();

        $this->fakeGoogleUser([
            'id' => 'google-1',
            'name' => 'Budi Santoso',
            'email' => 'Budi@Example.com',
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();

        $user = User::where('email', 'budi@example.com')->firstOrFail();

        $this->assertSame('google-1', $user->google_id);
        $this->assertSame(User::ROLE_MURID, $user->role);
        $this->assertSame(User::STATUS_MENUNGGU, $user->status);
        $this->assertNotNull($user->email_verified_at);

        Notification::assertSentOnDemand(NewUserRegistered::class);
    }

    public function test_google_callback_links_existing_email_account(): void
    {
        Notification::fake();

        $existing = User::factory()->create([
            'name' => 'Budi Lama',
            'email' => 'budi@example.com',
            'google_id' => null,
            'status' => User::STATUS_DISETUJUI,
        ]);

        $this->fakeGoogleUser([
            'id' => 'google-1',
            'name' => 'Budi Baru',
            'email' => 'budi@example.com',
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($existing);
        $this->assertSame('google-1', $existing->fresh()->google_id);
        $this->assertSame('Budi Lama', $existing->fresh()->name);
        $this->assertSame(1, User::where('email', 'budi@example.com')->count());

        Notification::assertNothingSent();
    }

    public function test_google_callback_does_not_link_an_unverified_email_account(): void
    {
        $existing = User::factory()->unverified()->create([
            'email' => 'budi@example.com',
            'google_id' => null,
            'status' => User::STATUS_DISETUJUI,
        ]);

        $this->fakeGoogleUser([
            'id' => 'google-1',
            'email' => 'budi@example.com',
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertNull($existing->fresh()->google_id);
        $this->assertNull($existing->fresh()->email_verified_at);
    }

    public function test_google_callback_rejects_unverified_google_email(): void
    {
        $this->fakeGoogleUser([
            'id' => 'google-1',
            'email' => 'budi@example.com',
            'email_verified' => false,
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'budi@example.com']);
    }

    public function test_google_callback_rotates_password_when_linking_email_account(): void
    {
        Notification::fake();

        $existing = User::factory()->create([
            'email' => 'budi@example.com',
            'google_id' => null,
            'status' => User::STATUS_DISETUJUI,
            'password' => Hash::make('password-lama'),
        ]);

        $this->fakeGoogleUser([
            'id' => 'google-1',
            'email' => 'budi@example.com',
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($existing);
        $this->assertFalse(Hash::check('password-lama', $existing->fresh()->password));
    }

    public function test_google_callback_rejects_missing_email(): void
    {
        $this->fakeGoogleUser(['email' => null]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_google_callback_handles_provider_error(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')
            ->once()
            ->andThrow(new RuntimeException('OAuth failed'));

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_google_callback_rejects_email_linked_to_another_google_account(): void
    {
        User::factory()->create([
            'email' => 'budi@example.com',
            'google_id' => 'google-lama',
        ]);

        $this->fakeGoogleUser([
            'id' => 'google-baru',
            'email' => 'budi@example.com',
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    /**
     * @param  array{id?: string, name?: string|null, email?: string|null, email_verified?: bool}  $attributes
     */
    private function fakeGoogleUser(array $attributes = []): void
    {
        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getId')->andReturn($attributes['id'] ?? 'google-123');
        $googleUser->shouldReceive('getNickname')->andReturn(null);
        $googleUser->shouldReceive('getName')->andReturn($attributes['name'] ?? 'Budi Santoso');
        $googleUser->shouldReceive('getEmail')->andReturn(
            array_key_exists('email', $attributes) ? $attributes['email'] : 'budi@example.com'
        );
        $googleUser->shouldReceive('getAvatar')->andReturn(null);
        $googleUser->shouldReceive('getRaw')->andReturn([
            'email_verified' => $attributes['email_verified'] ?? true,
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);
    }
}
