<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;

class SettingTest extends AdminTestCase
{
    public function test_settings_page_renders(): void
    {
        $this->signIn()->get(route('admin.settings.edit'))->assertOk()->assertSee('name="accent_color"', false);
    }

    public function test_settings_are_saved(): void
    {
        $this->signIn()->put(route('admin.settings.update'), [
            'site_name' => 'Acme Status',
            'site_description' => 'All our systems',
            'logo_url' => 'https://example.com/logo.png',
            'accent_color' => '#ff6600',
            'footer_text' => 'Made with care',
            'default_locale' => 'en',
            'support_url' => 'https://example.com/help',
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('Acme Status', Setting::get('site_name'));
        $this->assertSame('#ff6600', Setting::get('accent_color'));
        $this->assertSame('en', Setting::get('default_locale'));
        $this->assertSame('https://example.com/help', Setting::get('support_url'));
    }

    public function test_validation(): void
    {
        $this->signIn()->put(route('admin.settings.update'), [
            'site_name' => '', 'accent_color' => 'red', 'default_locale' => 'xx', 'logo_url' => 'nope',
        ])->assertSessionHasErrors(['site_name', 'accent_color', 'default_locale', 'logo_url']);
    }

    public function test_optional_fields_can_be_cleared(): void
    {
        Setting::set('footer_text', 'Old');

        $this->signIn()->put(route('admin.settings.update'), [
            'site_name' => 'Ups!time', 'accent_color' => '#4f46e5', 'default_locale' => 'tr', 'footer_text' => '',
        ])->assertSessionDoesntHaveErrors();

        $this->assertNull(Setting::get('footer_text'));
    }
}
