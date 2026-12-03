<?php

/**
 * The settings page inside a real WordPress: what the Unit suite's mocks cannot see.
 *
 * A class-based PHPUnit 9.6 test, run from tests/Integration's own Composer
 * setup, because WordPress' test suite supports PHPUnit 9 only.
 *
 * @see includes/Settings.php
 */

declare(strict_types=1);

namespace UAMSWeb\EmbeddedForms\Tests\Integration;

use UAMSWeb\EmbeddedForms\Plugin;
use UAMSWeb\EmbeddedForms\Settings;
use UAMSWeb\EmbeddedForms\Tests\Support\IntegrationTestCase;
use WPDieException;

final class SettingsTest extends IntegrationTestCase
{
    public function test_registers_its_hooks(): void
    {
        $this->assertNotFalse(has_action(Settings::menu_hook(), [Settings::class, 'register_page']));
        $this->assertNotFalse(has_action('admin_post_'.Settings::ACTION, [Settings::class, 'handle_save']));
    }

    public function test_the_list_is_one_network_option(): void
    {
        update_site_option(Settings::OPTION, ['https://forms.example.org/x', 'http://no.example.org']);

        $this->assertSame(['https://forms.example.org'], Settings::allowed_origins());
    }

    public function test_the_page_escapes_the_stored_list(): void
    {
        $this->actingAsManager();
        update_site_option(Settings::OPTION, ['https://forms.example.org']);

        ob_start();
        Settings::render_page();
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('>https://forms.example.org</textarea>', $html);
        $this->assertStringContainsString(Settings::NONCE, $html);
    }

    public function test_a_site_administrator_cannot_view_the_page_on_a_network(): void
    {
        if (! is_multisite()) {
            $this->markTestSkipped('A single site has no network role above the administrator.');
        }

        $this->actingAs('administrator');
        add_filter('wp_die_handler', static fn (): callable => static function (): never {
            throw new WPDieException('denied');
        });

        $this->expectException(WPDieException::class);

        Settings::render_page();
    }

    public function test_a_subscriber_cannot_view_the_page(): void
    {
        $this->actingAs('subscriber');
        add_filter('wp_die_handler', static fn (): callable => static function (): never {
            throw new WPDieException('denied');
        });

        $this->expectException(WPDieException::class);

        Settings::render_page();
    }

    public function test_a_save_without_a_valid_nonce_is_refused(): void
    {
        $this->actingAsManager();
        add_filter('wp_die_handler', static fn (): callable => static function (): never {
            throw new WPDieException('bad nonce');
        });
        $_POST[Settings::FIELD] = 'https://forms.example.org';

        $this->expectException(WPDieException::class);

        try {
            Settings::handle_save();
        } finally {
            unset($_POST[Settings::FIELD]);
        }
    }

    public function test_activation_records_the_version_and_uninstall_is_the_only_remover(): void
    {
        delete_option('uamswp_embedded_forms_version');

        Plugin::activate();
        Plugin::deactivate();

        $this->assertSame(UAMSWP_EMBEDDED_FORMS_VERSION, get_option('uamswp_embedded_forms_version'));
    }

    public function test_uninstall_removes_the_options_from_every_site_and_the_network(): void
    {
        $siteIds = [get_current_blog_id()];

        if (is_multisite()) {
            $created = self::factory()->blog->create();
            $this->assertIsInt($created);
            $siteIds[] = $created;
        }

        foreach ($siteIds as $siteId) {
            $this->onSite($siteId, static function (): void {
                update_option('uamswp_embedded_forms_version', '0.1.0');
            });
        }

        update_site_option(Settings::OPTION, ['https://forms.example.org']);

        define('WP_UNINSTALL_PLUGIN', 'uamswp-embedded-forms/uamswp-embedded-forms.php');
        require dirname(__DIR__, 2).'/uninstall.php';

        foreach ($siteIds as $siteId) {
            $this->onSite($siteId, function (): void {
                $this->assertFalse(get_option('uamswp_embedded_forms_version'));
            });
        }

        $this->assertFalse(get_site_option(Settings::OPTION));
    }

    /**
     * Run a callback on a site: switch_to_blog() exists only on a multisite.
     */
    private function onSite(int $siteId, callable $callback): void
    {
        if (! is_multisite()) {
            $callback();

            return;
        }

        switch_to_blog($siteId);

        try {
            $callback();
        } finally {
            restore_current_blog();
        }
    }

    /**
     * Make the current user one who may change the list: a super admin on a network.
     */
    private function actingAsManager(): void
    {
        $this->actingAs('administrator');

        if (is_multisite()) {
            grant_super_admin(get_current_user_id());
        }
    }

    /**
     * Make a new user with the role the current user.
     */
    private function actingAs(string $role): void
    {
        $id = self::factory()->user->create(['role' => $role]);

        if (! is_int($id)) {
            $this->fail('Could not create a '.$role.' user.');
        }

        wp_set_current_user($id);
    }
}
