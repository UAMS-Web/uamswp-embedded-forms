<?php

/**
 * Wires the plugin into WordPress.
 */

declare(strict_types=1);

namespace UAMSWeb\EmbeddedForms;

defined('ABSPATH') || exit;

final class Plugin
{
    /**
     * Register every hook the plugin uses.
     */
    public static function boot(): void
    {
        add_action('init', [self::class, 'load_textdomain']);
        add_action('init', [Block::class, 'register']);
        add_filter('uamswp_section_allowed_blocks', [AllowedBlocks::class, 'section']);
        // Later than the theme's own restriction of the marketing template, at priority 110.
        add_filter('allowed_block_types_all', [AllowedBlocks::class, 'marketing'], 120, 2);
        add_action(Settings::menu_hook(), [Settings::class, 'register_page']);
        add_action('admin_post_'.Settings::ACTION, [Settings::class, 'handle_save']);
    }

    /**
     * Load the plugin's translations.
     *
     * WordPress loads them on demand for plugins on WordPress.org; a plugin
     * that is not hosted there loads them itself.
     */
    public static function load_textdomain(): void
    {
        load_plugin_textdomain(
            'uamswp-embedded-forms',
            false,
            dirname(plugin_basename(UAMSWP_EMBEDDED_FORMS_FILE)).'/languages'
        );
    }

    /**
     * Run on activation. Never deletes data.
     *
     * The first activation records the version so a later release can tell
     * which migrations to run. Network activation runs this once for the
     * network; per-site setup belongs in a `wp_initialize_site` callback.
     */
    public static function activate(): void
    {
        add_option('uamswp_embedded_forms_version', UAMSWP_EMBEDDED_FORMS_VERSION, '', false);
    }

    /**
     * Run on deactivation. Never deletes data: removal belongs to uninstall.php alone.
     */
    public static function deactivate(): void
    {
        // Nothing is scheduled, so there is nothing to clear.
    }
}
