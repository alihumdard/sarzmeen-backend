<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
