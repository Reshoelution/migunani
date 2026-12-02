<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewUserRegistered extends Notification
{
    public function __construct(public User $user) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(trans('notifications.new_user.subject', [], 'id'))
            ->greeting(trans('notifications.new_user.greeting', [], 'id'))
            ->line(trans('notifications.new_user.line', [
                'name' => $this->user->name,
                'email' => $this->user->email,
            ], 'id'))
            ->action(trans('notifications.new_user.action', [], 'id'), route('filament.admin.resources.users.index'))
            ->line(trans('notifications.new_user.footer', [], 'id'));
    }
}
