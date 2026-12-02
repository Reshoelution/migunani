<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\NewUserRegistered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_is_notified_when_new_email_user_registers(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        Notification::assertSentOnDemand(
            NewUserRegistered::class,
            function (NewUserRegistered $notification, array $channels, object $notifiable): bool {
                return $notification->user->email === 'budi@example.com'
                    && $notifiable->routes['mail'] === config('app.admin.email');
            }
        );
    }

    public function test_notification_mail_contains_user_and_admin_link(): void
    {
        $user = User::factory()->make([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
        ]);

        $mail = (new NewUserRegistered($user))->toMail(new AnonymousNotifiable);

        $this->assertSame(trans('notifications.new_user.subject', [], 'id'), $mail->subject);
        $this->assertStringContainsString('Budi Santoso', implode(' ', $mail->introLines));
        $this->assertStringContainsString('budi@example.com', implode(' ', $mail->introLines));
        $this->assertSame(route('filament.admin.resources.users.index'), $mail->actionUrl);
    }
}
