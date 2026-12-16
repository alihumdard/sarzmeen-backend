<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Campaign;
use App\Models\Subscriber;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/*
 * One newsletter, to one subscriber.
 *
 * Deliberately not ShouldQueue. SendCampaign is already a queued job, so
 * queueing each notification inside it only adds a hop; and a queued
 * notification reloads its models from the database by id, which the
 * stand-in subscriber used by a test send does not have.
 */
class CampaignNotification extends Notification
{
    public function __construct(
        private readonly Campaign $campaign,
        private readonly Subscriber $subscriber,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->campaign->subject)
            /*
             * Providers check for this header before the message reaches a
             * spam filter, and it lets a reader opt out from their own mail
             * client without finding the link in the body.
             */
            ->withSymfonyMessage(function ($message) {
                $message->getHeaders()->addTextHeader(
                    'List-Unsubscribe',
                    '<'.$this->subscriber->unsubscribeUrl().'>',
                );
                $message->getHeaders()->addTextHeader(
                    'List-Unsubscribe-Post',
                    'List-Unsubscribe=One-Click',
                );
            })
            ->markdown('mail.campaign.send', [
                'campaign' => $this->campaign,
                'unsubscribeUrl' => $this->subscriber->unsubscribeUrl(),
                'siteUrl' => rtrim((string) config('app.frontend_url'), '/'),
            ]);
    }
}
