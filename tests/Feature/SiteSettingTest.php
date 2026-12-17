<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SiteSettingTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::findOrCreate('admin', 'web');
        $role->givePermissionTo(Permission::findOrCreate('settings.manage', 'web'));

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    /**
     * Most settings are empty until somebody fills them in, and the form
     * sends every field on every save. Requiring a value meant one blank
     * field failed the whole save with "the settings.2.value field is
     * required", which is how the tracking code box could not be saved.
     */
    public function test_a_setting_can_be_saved_empty(): void
    {
        $this->actingAs($this->admin())
            ->putJson('/api/admin/settings/seo', [
                'settings' => [
                    ['key' => 'headerCode', 'value' => '<script>a()</script>'],
                    ['key' => 'bodyCode', 'value' => ''],
                ],
            ])
            ->assertOk();

        $this->assertSame('<script>a()</script>', SiteSetting::getValue('seo', 'headerCode'));
        $this->assertSame('', SiteSetting::getValue('seo', 'bodyCode'));
    }

    public function test_a_filled_setting_can_be_cleared_again(): void
    {
        SiteSetting::setValue('seo', 'headerCode', '<script>a()</script>');

        $this->actingAs($this->admin())
            ->putJson('/api/admin/settings/seo', [
                'settings' => [['key' => 'headerCode', 'value' => '']],
            ])
            ->assertOk();

        $this->assertSame('', SiteSetting::getValue('seo', 'headerCode'));
    }

    /** A missing value is still a mistake, unlike an empty one. */
    public function test_a_setting_without_a_value_is_refused(): void
    {
        $this->actingAs($this->admin())
            ->putJson('/api/admin/settings/seo', [
                'settings' => [['key' => 'headerCode']],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('settings.0.value');
    }

    public function test_a_single_key_can_be_cleared(): void
    {
        SiteSetting::setValue('seo', 'headerCode', '<script>a()</script>');

        $this->actingAs($this->admin())
            ->putJson('/api/admin/settings/seo/headerCode', ['value' => ''])
            ->assertOk();

        $this->assertSame('', SiteSetting::getValue('seo', 'headerCode'));
    }

    public function test_settings_cannot_be_changed_without_signing_in(): void
    {
        $this->putJson('/api/admin/settings/seo', [
            'settings' => [['key' => 'headerCode', 'value' => 'x']],
        ])->assertStatus(401);
    }
}
