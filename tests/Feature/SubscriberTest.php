<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Subscriber;
use App\Models\User;
use App\Notifications\SubscriberJoinedNotification;
use App\Notifications\SubscriberWelcomeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * The newsletter sign-up.
 *
 * Before this, the strip on the homepage thanked the visitor and threw
 * the address away. These tests are mostly about the address surviving.
 */
class SubscriberTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_address_is_kept(): void
    {
        $this->postJson('/api/subscribers', ['email' => 'reader@example.com'])
            ->assertStatus(201);

        $this->assertDatabaseHas('subscribers', [
            'email' => 'reader@example.com',
            'source' => 'website',
        ]);
    }

    public function test_the_address_is_stored_in_lower_case(): void
    {
        $this->postJson('/api/subscribers', ['email' => '  Reader@Example.COM '])
            ->assertStatus(201);

        $this->assertDatabaseHas('subscribers', ['email' => 'reader@example.com']);
        $this->assertSame(1, Subscriber::count());
    }

    public function test_signing_up_twice_does_not_fail_or_duplicate(): void
    {
        $this->postJson('/api/subscribers', ['email' => 'reader@example.com'])
            ->assertStatus(201);

        /* A second attempt reads as success: telling the visitor they
           are already on the list confirms the address to anyone who
           types it, and there is nothing for them to do either way. */
        $this->postJson('/api/subscribers', ['email' => 'reader@example.com'])
            ->assertStatus(201);

        $this->assertSame(1, Subscriber::count());
    }

    public function test_an_unsubscribed_address_can_come_back(): void
    {
        Subscriber::create([
            'email' => 'reader@example.com',
            'unsubscribed_at' => now()->subMonth(),
        ]);

        $this->postJson('/api/subscribers', ['email' => 'reader@example.com'])
            ->assertStatus(201);

        $this->assertNull(Subscriber::first()->unsubscribed_at);
        $this->assertSame(1, Subscriber::count());
    }

    public function test_a_malformed_address_is_refused(): void
    {
        $this->postJson('/api/subscribers', ['email' => 'not-an-address'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->assertSame(0, Subscriber::count());
    }

    public function test_an_empty_submission_is_refused(): void
    {
        $this->postJson('/api/subscribers', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_the_source_is_recorded(): void
    {
        $this->postJson('/api/subscribers', [
            'email' => 'reader@example.com',
            'source' => 'blog',
        ])->assertStatus(201);

        $this->assertDatabaseHas('subscribers', [
            'email' => 'reader@example.com',
            'source' => 'blog',
        ]);
    }

    public function test_the_active_scope_leaves_out_those_who_left(): void
    {
        Subscriber::create(['email' => 'here@example.com']);
        Subscriber::create([
            'email' => 'gone@example.com',
            'unsubscribed_at' => now(),
        ]);

        $this->assertSame(1, Subscriber::active()->count());
        $this->assertSame(2, Subscriber::count());
    }

    private function admin(): User
    {
        Role::findOrCreate('admin', 'web');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_a_new_sign_up_mails_the_admin_and_the_reader(): void
    {
        Notification::fake();
        $admin = $this->admin();

        $this->postJson('/api/subscribers', [
            'email' => 'reader@example.com',
            'source' => 'footer',
        ])->assertStatus(201);

        Notification::assertSentTo($admin, SubscriberJoinedNotification::class);
        Notification::assertSentOnDemand(SubscriberWelcomeNotification::class);
    }

    public function test_signing_up_again_mails_nobody(): void
    {
        $this->admin();
        $this->postJson('/api/subscribers', ['email' => 'reader@example.com']);

        /* Faked only now, so the first sign-up's mail is not counted. A
           repeat submission changes nothing, and mailing anyway would let
           anyone fill that inbox through the public form. */
        Notification::fake();

        $this->postJson('/api/subscribers', ['email' => 'reader@example.com'])
            ->assertStatus(201);

        Notification::assertNothingSent();
    }

    public function test_a_returning_reader_is_mailed_again(): void
    {
        Notification::fake();
        $admin = $this->admin();

        Subscriber::create([
            'email' => 'reader@example.com',
            'unsubscribed_at' => now()->subMonth(),
        ]);

        $this->postJson('/api/subscribers', ['email' => 'reader@example.com'])
            ->assertStatus(201);

        Notification::assertSentTo($admin, SubscriberJoinedNotification::class);
        Notification::assertSentOnDemand(SubscriberWelcomeNotification::class);
    }

    public function test_a_mail_failure_does_not_fail_the_sign_up(): void
    {
        $this->admin();

        /* The address is already saved by the time mail is attempted, so a
           broken mailer must not show the visitor an error for a sign-up
           that worked. */
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

        $this->postJson('/api/subscribers', ['email' => 'reader@example.com'])
            ->assertStatus(201);

        $this->assertDatabaseHas('subscribers', ['email' => 'reader@example.com']);
    }
}
