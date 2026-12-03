<?php

/**
 * UAMSWeb\EmbeddedForms\Plugin, with WordPress mocked.
 *
 * @see includes/Plugin.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMSWeb\EmbeddedForms\Block;
use UAMSWeb\EmbeddedForms\Plugin;
use UAMSWeb\EmbeddedForms\Settings;

use function Brain\Monkey\Actions\expectAdded;

beforeEach(function (): void {
    if (! defined('UAMSWP_EMBEDDED_FORMS_FILE')) {
        define('UAMSWP_EMBEDDED_FORMS_FILE', '/plugins/uamswp-embedded-forms/uamswp-embedded-forms.php');
        define('UAMSWP_EMBEDDED_FORMS_VERSION', '0.1.0');
    }
});

it('registers its hooks on boot', function (): void {
    Functions\when('is_multisite')->justReturn(true);
    expectAdded('init')->once()->with([Plugin::class, 'load_textdomain']);
    expectAdded('init')->once()->with([Block::class, 'register']);
    expectAdded('network_admin_menu')->once()->with([Settings::class, 'register_page']);
    expectAdded('admin_post_'.Settings::ACTION)->once()->with([Settings::class, 'handle_save']);

    Plugin::boot();
});

it('loads the translations from the languages folder', function (): void {
    Functions\when('plugin_basename')->justReturn('uamswp-embedded-forms/uamswp-embedded-forms.php');
    Functions\expect('load_plugin_textdomain')
        ->once()
        ->with('uamswp-embedded-forms', false, 'uamswp-embedded-forms/languages');

    Plugin::load_textdomain();
});

it('records the version on activation and deletes nothing', function (): void {
    Functions\expect('add_option')->once()->with('uamswp_embedded_forms_version', '0.1.0', '', false);
    Functions\expect('delete_option')->never();

    Plugin::activate();
});

it('deletes nothing on deactivation', function (): void {
    Functions\expect('delete_option')->never();
    Functions\expect('delete_site_option')->never();

    Plugin::deactivate();
});
