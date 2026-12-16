<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendCampaign;
use App\Models\Campaign;
use App\Models\Subscriber;
use App\Models\User;
use App\Notifications\CampaignNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CampaignTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::findOrCreate('admin', 'web');
        $role->givePermissionTo(Permission::findOrCreate('inquiries.view.any', 'web'));

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_a_draft_can_be_written(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/api/admin/campaigns', [
                'subject' => 'New listings in Lahore',
                'body' => 'Five new properties went up this week.',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'draft');

        $this->assertSame(1, Campaign::count());
    }

    public function test_a_campaign_needs_a_subject_and_a_body(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/api/admin/campaigns', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['subject', 'body']);
    }

    public function test_sending_queues_the_job(): void
    {
        Bus::fake();
        Subscriber::create(['email' => 'reader@example.com']);

        $campaign = Campaign::create([
            'subject' => 'Hello',
            'body' => 'Body',
            'status' => 'draft',
        ]);

        $this->actingAs($this->admin())
            ->postJson("/api/admin/campaigns/{$campaign->id}/send")
            ->assertOk();

        Bus::assertDispatched(SendCampaign::class);
        $this->assertSame('sending', $campaign->fresh()->status);
    }

    public function test_sending_with_nobody_on_the_list_is_refused(): void
    {
        Bus::fake();

        $campaign = Campaign::create([
            'subject' => 'Hello',
            'body' => 'Body',
            'status' => 'draft',
        ]);

        $this->actingAs($this->admin())
            ->postJson("/api/admin/campaigns/{$campaign->id}/send")
            ->assertStatus(422);

        Bus::assertNotDispatched(SendCampaign::class);
    }

    public function test_a_campaign_cannot_be_sent_twice(): void
    {
        Bus::fake();
        Subscriber::create(['email' => 'reader@example.com']);

        $campaign = Campaign::create([
            'subject' => 'Hello',
            'body' => 'Body',
            'status' => 'sent',
        ]);

        $this->actingAs($this->admin())
            ->postJson("/api/admin/campaigns/{$campaign->id}/send")
            ->assertStatus(422);

        Bus::assertNotDispatched(SendCampaign::class);
    }

    public function test_a_sent_campaign_cannot_be_edited(): void
    {
        $campaign = Campaign::create([
            'subject' => 'Hello',
            'body' => 'Body',
            'status' => 'sent',
        ]);

        $this->actingAs($this->admin())
            ->putJson("/api/admin/campaigns/{$campaign->id}", [
                'subject' => 'Changed',
                'body' => 'Changed',
            ])
            ->assertStatus(422);

        $this->assertSame('Hello', $campaign->fresh()->subject);
    }

    public function test_the_job_mails_everyone_still_on_the_list(): void
    {
        Notification::fake();

        Subscriber::create(['email' => 'here@example.com']);
        Subscriber::create(['email' => 'also@example.com']);
        Subscriber::create([
            'email' => 'gone@example.com',
            'unsubscribed_at' => now(),
        ]);

        $campaign = Campaign::create([
            'subject' => 'Hello',
            'body' => 'Body',
            'status' => 'sending',
        ]);

        (new SendCampaign($campaign))->handle();

        Notification::assertCount(2);
        $this->assertSame('sent', $campaign->fresh()->status);
        $this->assertSame(2, $campaign->fresh()->recipients);
    }

    /**
     * The stand-in subscriber is never saved, and a queued notification
     * reloads its models from the database by id. Faking the notification
     * hid that: every real test send failed in the queue and no mail went
     * out. This drives the mailer instead, so the serialisation is real.
     */
    public function test_a_test_send_actually_sends(): void
    {
        /* The array mailer really renders and delivers, so a notification
           that cannot be built or serialised fails here. Mail::fake would
           not: it does not see notification mail at all. */
        config(['mail.default' => 'array']);

        $campaign = Campaign::create([
            'subject' => 'Hello',
            'body' => 'Body',
            'status' => 'draft',
        ]);

        $this->actingAs($this->admin())
            ->postJson("/api/admin/campaigns/{$campaign->id}/test", [
                'email' => 'tester@example.com',
            ])
            ->assertOk();

        $sent = app('mailer')->getSymfonyTransport()->messages();

        $this->assertCount(1, $sent);
        $this->assertSame('Hello', $sent[0]->getOriginalMessage()->getSubject());
    }

    public function test_a_test_send_does_not_add_the_tester_to_the_list(): void
    {
        Notification::fake();

        $campaign = Campaign::create([
            'subject' => 'Hello',
            'body' => 'Body',
            'status' => 'draft',
        ]);

        $this->actingAs($this->admin())
            ->postJson("/api/admin/campaigns/{$campaign->id}/test", [
                'email' => 'tester@example.com',
            ])
            ->assertOk();

        Notification::assertSentOnDemand(CampaignNotification::class);
        $this->assertSame(0, Subscriber::count());
    }

    public function test_a_subscriber_can_unsubscribe_with_their_token(): void
    {
        $subscriber = Subscriber::create(['email' => 'reader@example.com']);
        $token = $subscriber->unsubscribeToken();

        $this->postJson('/api/subscribers/unsubscribe', ['token' => $token])
            ->assertOk();

        $this->assertNotNull($subscriber->fresh()->unsubscribed_at);
    }

    public function test_a_wrong_token_removes_nobody(): void
    {
        $subscriber = Subscriber::create(['email' => 'reader@example.com']);
        $subscriber->unsubscribeToken();

        /* Reads as success either way: the person wanted off the list, and
           a different answer would say whether a token was real. */
        $this->postJson('/api/subscribers/unsubscribe', ['token' => 'not-a-real-token'])
            ->assertOk();

        $this->assertNull($subscriber->fresh()->unsubscribed_at);
    }

    public function test_a_non_admin_cannot_reach_campaigns(): void
    {
        $this->getJson('/api/admin/campaigns')->assertStatus(401);
    }
}
