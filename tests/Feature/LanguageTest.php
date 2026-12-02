<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_switch_language(): void
    {
        $this->from('/login')
            ->post(route('language.update'), ['locale' => 'en'])
            ->assertRedirect('/login');

        $this->assertSame('en', session('locale'));
    }

    public function test_guest_language_from_session_is_used(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get('/login')
            ->assertOk()
            ->assertSee('Sign in with Google');
    }

    public function test_home_page_uses_selected_language(): void
    {
        $this->withSession(['locale' => 'ja'])
            ->get('/')
            ->assertOk()
            ->assertSee('日本語を少しずつ学ぼう。');
    }

    public function test_registration_uses_selected_language(): void
    {
        $this->withSession(['locale' => 'en'])->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertSame('en', User::where('email', 'budi@example.com')->firstOrFail()->locale);
    }

    public function test_invalid_language_is_rejected(): void
    {
        $this->post(route('language.update'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
    }

    public function test_authenticated_user_language_is_saved(): void
    {
        $user = User::factory()->create([
            'locale' => 'id',
            'status' => User::STATUS_MENUNGGU,
        ]);

        $this->actingAs($user)
            ->from('/pending')
            ->post(route('language.update'), ['locale' => 'ja'])
            ->assertRedirect('/pending');

        $this->assertSame('ja', $user->fresh()->locale);
        $this->assertSame('ja', session('locale'));
    }

    public function test_authenticated_user_language_overrides_session(): void
    {
        $user = User::factory()->create([
            'locale' => 'ja',
            'status' => User::STATUS_MENUNGGU,
        ]);

        $this->actingAs($user)
            ->withSession(['locale' => 'en'])
            ->get('/pending')
            ->assertOk()
            ->assertSee('アカウント承認待ち');
    }
}
