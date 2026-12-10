<?php

/**
 * UAMSWeb\EmbeddedForms\Settings, with WordPress mocked.
 *
 * @see includes/Settings.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMSWeb\EmbeddedForms\Settings;

use function Brain\Monkey\Functions\stubEscapeFunctions;
use function Brain\Monkey\Functions\stubTranslationFunctions;
use function Brain\Monkey\Functions\when;

beforeEach(function (): void {
    stubEscapeFunctions();
    stubTranslationFunctions();
});

it('is a network setting on a multisite network', function (): void {
    when('is_multisite')->justReturn(true);

    expect(Settings::capability())->toBe('manage_network_options')
        ->and(Settings::menu_hook())->toBe('network_admin_menu');
});

it('is a site setting on a single site', function (): void {
    when('is_multisite')->justReturn(false);

    expect(Settings::capability())->toBe('manage_options')
        ->and(Settings::menu_hook())->toBe('admin_menu');
});

it('cleans the stored list on the way out', function (): void {
    when('get_site_option')->justReturn(['https://a.example.org/x', 5, 'http://b.example.org', 'a.example.org']);

    expect(Settings::allowed_origins())->toBe(['https://a.example.org']);
});

it('treats a stored value that is not a list as empty', function (): void {
    when('get_site_option')->justReturn('https://a.example.org');

    expect(Settings::allowed_origins())->toBe([]);
});

it('refuses to render the page without the capability', function (): void {
    when('is_multisite')->justReturn(true);
    Functions\expect('current_user_can')->once()->with('manage_network_options')->andReturn(false);
    Functions\expect('wp_die')->once()->with(Mockery::type('string'), 403)->andReturnUsing(static function (): never {
        throw new RuntimeException('wp_die');
    });

    expect(fn () => Settings::render_page())->toThrow(RuntimeException::class, 'wp_die');
});

it('escapes the stored list where it prints it', function (): void {
    when('is_multisite')->justReturn(true);
    when('current_user_can')->justReturn(true);
    when('get_admin_page_title')->justReturn('Title');
    when('admin_url')->returnArg();
    when('wp_nonce_field')->justReturn('');
    when('submit_button')->justReturn('');
    when('esc_textarea')->alias(static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES));
    when('get_site_option')->justReturn(['https://a.example.org']);

    ob_start();
    Settings::render_page();
    $html = (string) ob_get_clean();

    expect($html)->toContain('>https://a.example.org</textarea>');
});

it('refuses to save without the capability and never reaches the nonce', function (): void {
    when('is_multisite')->justReturn(true);
    Functions\expect('current_user_can')->once()->andReturn(false);
    Functions\expect('wp_die')->once()->with(Mockery::type('string'), 403)->andReturnUsing(static function (): never {
        throw new RuntimeException('wp_die');
    });
    Functions\expect('check_admin_referer')->never();
    Functions\expect('update_site_option')->never();

    expect(fn () => Settings::handle_save())->toThrow(RuntimeException::class, 'wp_die');
});

it('saves the cleaned list after the nonce check', function (): void {
    when('is_multisite')->justReturn(true);
    when('current_user_can')->justReturn(true);
    when('wp_unslash')->returnArg();
    when('sanitize_textarea_field')->returnArg();
    when('network_admin_url')->returnArg();
    when('add_query_arg')->justReturn('settings.php?page=uamswp-embedded-forms');
    Functions\expect('check_admin_referer')->once()->with(Settings::ACTION, Settings::NONCE);
    Functions\expect('update_site_option')->once()->with(Settings::OPTION, ['https://a.example.org']);
    Functions\expect('wp_safe_redirect')->once()->andReturnUsing(static function (): never {
        throw new RuntimeException('redirect');
    });

    $_POST[Settings::FIELD] = "https://a.example.org/form\nhttp://b.example.org";

    try {
        expect(fn () => Settings::handle_save())->toThrow(RuntimeException::class, 'redirect');
    } finally {
        unset($_POST[Settings::FIELD]);
    }
});

it('adds the page under Network Admin > Settings on a network', function (): void {
    when('is_multisite')->justReturn(true);
    Functions\expect('add_submenu_page')->once()->with('settings.php', 'Embedded Forms', 'Embedded Forms', 'manage_network_options', Settings::PAGE, [Settings::class, 'render_page']);
    Functions\expect('add_options_page')->never();

    Settings::register_page();
});

it('adds the page under Settings on a single site', function (): void {
    when('is_multisite')->justReturn(false);
    Functions\expect('add_options_page')->once()->with('Embedded Forms', 'Embedded Forms', 'manage_options', Settings::PAGE, [Settings::class, 'render_page']);
    Functions\expect('add_submenu_page')->never();

    Settings::register_page();
});

it('points back at the page it lives on', function (bool $multisite, string $expected): void {
    when('is_multisite')->justReturn($multisite);
    when('network_admin_url')->alias(static fn (string $path): string => '/wp-admin/network/'.$path);
    when('admin_url')->alias(static fn (string $path): string => '/wp-admin/'.$path);
    when('add_query_arg')->alias(static fn (string $key, string $value, string $url): string => $url.'?'.$key.'='.$value);

    expect(Settings::page_url())->toBe($expected);
})->with([
    'network' => [true, '/wp-admin/network/settings.php?page=uamswp-embedded-forms'],
    'single site' => [false, '/wp-admin/options-general.php?page=uamswp-embedded-forms'],
]);

it('saves an empty list when the field is missing', function (): void {
    when('is_multisite')->justReturn(true);
    when('current_user_can')->justReturn(true);
    when('network_admin_url')->returnArg();
    when('add_query_arg')->justReturn('settings.php?page=uamswp-embedded-forms');
    Functions\expect('check_admin_referer')->once();
    Functions\expect('update_site_option')->once()->with(Settings::OPTION, []);
    Functions\expect('wp_safe_redirect')->once()->andReturnUsing(static function (): never {
        throw new RuntimeException('redirect');
    });

    expect(fn () => Settings::handle_save())->toThrow(RuntimeException::class, 'redirect');
});

it('saves an empty list when the field is not a string', function (): void {
    when('is_multisite')->justReturn(true);
    when('current_user_can')->justReturn(true);
    when('wp_unslash')->returnArg();
    when('network_admin_url')->returnArg();
    when('add_query_arg')->justReturn('settings.php?page=uamswp-embedded-forms');
    Functions\expect('check_admin_referer')->once();
    Functions\expect('sanitize_textarea_field')->never();
    Functions\expect('update_site_option')->once()->with(Settings::OPTION, []);
    Functions\expect('wp_safe_redirect')->once()->andReturnUsing(static function (): never {
        throw new RuntimeException('redirect');
    });

    $_POST[Settings::FIELD] = ['https://a.example.org'];

    try {
        expect(fn () => Settings::handle_save())->toThrow(RuntimeException::class, 'redirect');
    } finally {
        unset($_POST[Settings::FIELD]);
    }
});

it('shows the saved notice only after a save', function (bool $updated, bool $shown): void {
    when('is_multisite')->justReturn(true);
    when('current_user_can')->justReturn(true);
    when('get_admin_page_title')->justReturn('Title');
    when('admin_url')->returnArg();
    when('wp_nonce_field')->justReturn('');
    when('submit_button')->justReturn('');
    when('get_site_option')->justReturn([]);

    if ($updated) {
        $_GET['updated'] = '1';
    }

    try {
        ob_start();
        Settings::render_page();
        $html = (string) ob_get_clean();
    } finally {
        unset($_GET['updated']);
    }

    expect(str_contains($html, 'Settings saved.'))->toBe($shown);
})->with([
    'after a save' => [true, true],
    'on a plain visit' => [false, false],
]);

it('prints the form with its nonce, labels and submit button', function (): void {
    when('is_multisite')->justReturn(true);
    when('current_user_can')->justReturn(true);
    when('get_admin_page_title')->justReturn('Title');
    when('admin_url')->returnArg();
    when('get_site_option')->justReturn([]);
    Functions\expect('wp_nonce_field')->once()->with(Settings::ACTION, Settings::NONCE)->andReturnUsing(static function (): void {
        echo '<input type="hidden" name="nonce-marker">';
    });
    Functions\expect('submit_button')->once()->andReturnUsing(static function (): void {
        echo '<input type="submit" name="submit-marker">';
    });

    ob_start();
    Settings::render_page();
    $html = (string) ob_get_clean();

    expect($html)
        ->toContain('The UAMS Embedded Form blocks only embed forms from these origins.')
        ->toContain('>Allowed origins</label>')
        ->toContain('name="nonce-marker"')
        ->toContain('name="submit-marker"')
        ->toContain('name="'.Settings::FIELD.'"');
});
