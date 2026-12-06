<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * One phone number, one account — and the same number however it is
 * written, so changing the format is not a way around the rule.
 */
class UniquePhoneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        /* Registration logs the new user in and regenerates the session.
           Sanctum only starts one for a request it considers stateful,
           which it decides from the origin — hence the header, and the
           session put in place behind it. */
        $this->withHeader('Referer', 'http://localhost');
        $this->startSession();

        /* Registration assigns a role, which a fresh test database has
           none of. */
        Role::findOrCreate('user', 'web');
    }

    /** A user with a phone number already on file. */
    private function userWith(string $phone, ?string $email = null): User
    {
        return User::factory()->create([
            'phone' => $phone,
            'email' => $email ?? 'user'.str()->random(6).'@example.com',
            /* Writing a profile sits behind the 'approved' middleware. */
            'status' => AccountStatus::Approved,
        ]);
    }

    /** @return array<string, array{string, string}> */
    public static function sameNumberWrittenDifferently(): array
    {
        return [
            'spaces'            => ['03001234567', '0300 1234567'],
            'dashes'            => ['03001234567', '0300-1234567'],
            'country code'      => ['03001234567', '+923001234567'],
            'code with spaces'  => ['03001234567', '+92 300 1234567'],
            'double-zero code'  => ['03001234567', '00923001234567'],
            'brackets'          => ['03001234567', '(0300) 123 4567'],
            'no trunk zero'     => ['03001234567', '3001234567'],
        ];
    }

    #[DataProvider('sameNumberWrittenDifferently')]
    public function test_the_same_line_written_differently_is_one_number(
        string $stored,
        string $retyped,
    ): void {
        $this->assertTrue(
            PhoneNumber::matches($stored, $retyped),
            "'{$retyped}' should be read as the same number as '{$stored}'",
        );
    }

    public function test_different_numbers_stay_different(): void
    {
        $this->assertFalse(PhoneNumber::matches('03001234567', '03001234568'));
        $this->assertFalse(PhoneNumber::matches('03001234567', '03111234567'));
    }

    public function test_an_empty_or_too_short_entry_has_nothing_to_compare(): void
    {
        $this->assertNull(PhoneNumber::canonical(null));
        $this->assertNull(PhoneNumber::canonical(''));
        $this->assertNull(PhoneNumber::canonical('   '));
        $this->assertNull(PhoneNumber::canonical('12345'));
    }

    public function test_a_foreign_number_keeps_its_own_country_code(): void
    {
        /* +44 is British; it must not be rewritten as Pakistani. */
        $this->assertSame('447700900123', PhoneNumber::canonical('+44 7700 900123'));
        $this->assertSame('971501234567', PhoneNumber::canonical('+971 50 123 4567'));

        $this->assertFalse(
            PhoneNumber::matches('+44 7700 900123', '+92 7700 900123'),
        );
    }

    public function test_registration_refuses_a_number_already_held(): void
    {
        $this->userWith('03001234567');

        $this->postJson('/api/register', [
            'name' => 'Second Person',
            'email' => 'second@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
            'phone' => '03001234567',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');
    }

    public function test_registration_refuses_the_same_number_rewritten(): void
    {
        $this->userWith('03001234567');

        $this->postJson('/api/register', [
            'name' => 'Second Person',
            'email' => 'second@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
            /* The same line, dressed as an international number. */
            'phone' => '+92 300 1234567',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');
    }

    public function test_registration_allows_a_number_nobody_holds(): void
    {
        $this->userWith('03001234567');

        $this->post('/api/register', [
            'name' => 'Second Person',
            'email' => 'second@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
            'phone' => '03009999999',
        ], ['Accept' => 'application/json'])->assertStatus(201);
    }

    public function test_registration_still_allows_no_number_at_all(): void
    {
        $this->userWith('03001234567');

        $this->post('/api/register', [
                'name' => 'Second Person',
                'email' => 'second@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            'role' => 'user',
        ], ['Accept' => 'application/json'])->assertStatus(201);
    }

    public function test_a_user_may_save_their_profile_keeping_their_own_number(): void
    {
        $user = $this->userWith('03001234567', 'me@example.com');

        $this->actingAs($user)
            ->putJson('/api/my/profile', [
                'name' => 'New Name',
                'email' => 'me@example.com',
                'phone' => '03001234567',
            ])
            ->assertOk();
    }

    public function test_a_user_cannot_take_a_number_another_account_holds(): void
    {
        $this->userWith('03001234567');
        $user = $this->userWith('03009999999', 'me@example.com');

        $this->actingAs($user)
            ->putJson('/api/my/profile', [
                'name' => 'My Name',
                'email' => 'me@example.com',
                'phone' => '03001234567',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');
    }

    public function test_numbers_shared_before_the_rule_do_not_lock_anyone_out(): void
    {
        /* Two accounts already on one number, as the live data had. */
        $first = $this->userWith('03065489285', 'first@example.com');
        $this->userWith('03065489285');

        /* The older account can still save its profile. */
        $this->actingAs($first)
            ->putJson('/api/my/profile', [
                'name' => 'Still Me',
                'email' => 'first@example.com',
                'phone' => '03065489285',
            ])
            ->assertOk();
    }
}
