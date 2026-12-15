<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the team that somebody signed up for the newsletter. */
class SubscriberJoinedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Subscriber $subscriber,
        private readonly bool $returning = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->returning
                ? 'Newsletter: a reader came back'
                : 'Newsletter: a new subscriber')
            ->markdown('mail.subscriber.joined', [
                'subscriber' => $this->subscriber,
                'notifiable' => $notifiable,
                'returning' => $this->returning,
                'where' => self::describeSource($this->subscriber->source),
                'actionUrl' => rtrim((string) config('app.frontend_url'), '/')
                    .'/admin/subscribers',
            ]);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'subscriber_joined',
            'subscriber_id' => $this->subscriber->id,
            'email' => $this->subscriber->email,
            'source' => $this->subscriber->source,
            'returning' => $this->returning,
        ];
    }

    /** The sign-up sits in three places; which one tells us what works. */
    public static function describeSource(?string $source): string
    {
        return match ($source) {
            'footer' => 'the footer sign-up',
            'strip' => 'the homepage strip',
            'blog' => 'the blog sign-up',
            default => 'the website',
        };
    }
}
