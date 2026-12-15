<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Confirms the sign-up to the reader.
 *
 * It goes out on a repeat sign-up too. Anyone can type someone else's
 * address into the form, and this is how that person finds out and can
 * take it off again.
 */
class SubscriberWelcomeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $email,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('You are on the Sarzameen X list')
            ->markdown('mail.subscriber.welcome', [
                'email' => $this->email,
                'siteUrl' => rtrim((string) config('app.frontend_url'), '/'),
            ]);
    }
}
