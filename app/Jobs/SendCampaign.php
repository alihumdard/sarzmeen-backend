<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\Subscriber;
use App\Notifications\CampaignNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Sends one campaign to everyone still on the list.
 *
 * The work happens here rather than in the request so that a list of any
 * size does not hold the admin's browser open, and so a provider that
 * rejects one address does not stop the rest.
 */
class SendCampaign implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;

    public function __construct(
        private readonly Campaign $campaign,
    ) {}

    public function handle(): void
    {
        $sent = 0;

        Subscriber::active()->chunkById(100, function ($subscribers) use (&$sent) {
            foreach ($subscribers as $subscriber) {
                try {
                    Notification::route('mail', $subscriber->email)
                        ->notify(new CampaignNotification($this->campaign, $subscriber));

                    $sent++;
                } catch (\Throwable $e) {
                    /* One bad address must not stop the rest of the list. */
                    Log::warning('Campaign delivery failed for one subscriber', [
                        'campaign_id' => $this->campaign->id,
                        'subscriber_id' => $subscriber->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });

        $this->campaign->update([
            'status' => 'sent',
            'recipients' => $sent,
            'sent_at' => now(),
        ]);
    }

    public function failed(\Throwable $e): void
    {
        $this->campaign->update(['status' => 'failed']);

        Log::error('Campaign send failed', [
            'campaign_id' => $this->campaign->id,
            'error' => $e->getMessage(),
        ]);
    }
}
