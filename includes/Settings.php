<?php

/**
 * The allowed form origins: one list for the whole network.
 *
 * On a multisite network the screen is under Network Admin > Settings and
 * needs `manage_network_options`; on a single site it is under Settings and
 * needs `manage_options`. Either way the list is a network (site) option, so
 * every site embeds from the same origins.
 *
 * The save goes through admin-post with a capability check, a nonce and
 * sanitized input; every value is escaped where it is printed.
 *
 * @see https://developer.wordpress.org/apis/security/
 */

declare(strict_types=1);

namespace UAMSWeb\EmbeddedForms;

defined('ABSPATH') || exit;

final class Settings
{
    /** The admin-post action and the nonce action. */
    public const ACTION = 'uamswp_embedded_forms_save';

    /** The nonce field name. */
    public const NONCE = 'uamswp_embedded_forms_nonce';

    /** The network option that holds the allowed origins, a list of strings. */
    public const OPTION = 'uamswp_embedded_forms_allowed_origins';

    /** The menu and page slug. */
    public const PAGE = 'uamswp-embedded-forms';

    /** The form field that carries the list. */
    public const FIELD = 'allowed_origins';

    /**
     * The capability that may change the list: a network setting on a network.
     */
    public static function capability(): string
    {
        return is_multisite() ? 'manage_network_options' : 'manage_options';
    }

    /**
     * The menu hook the page is added on.
     */
    public static function menu_hook(): string
    {
        return is_multisite() ? 'network_admin_menu' : 'admin_menu';
    }

    /**
     * The allowed origins, cleaned again on the way out in case the option was
     * written some other way.
     *
     * @return list<string>
     */
    public static function allowed_origins(): array
    {
        $stored = get_site_option(self::OPTION, []);

        if (! is_array($stored)) {
            return [];
        }

        return Origins::parse_list(implode("\n", array_filter($stored, is_string(...))));
    }

    /**
     * Add the page under (Network Admin) Settings.
     */
    public static function register_page(): void
    {
        $title = __('Embedded Forms', 'uamswp-embedded-forms');

        if (is_multisite()) {
            add_submenu_page('settings.php', $title, $title, self::capability(), self::PAGE, [self::class, 'render_page']);

            return;
        }

        add_options_page($title, $title, self::capability(), self::PAGE, [self::class, 'render_page']);
    }

    /**
     * The URL of the page, for the redirect after a save.
     */
    public static function page_url(): string
    {
        return is_multisite()
            ? add_query_arg('page', self::PAGE, network_admin_url('settings.php'))
            : add_query_arg('page', self::PAGE, admin_url('options-general.php'));
    }

    /**
     * Print the page. Every dynamic value is escaped where it is printed.
     */
    public static function render_page(): void
    {
        if (! current_user_can(self::capability())) {
            wp_die(esc_html__('You do not have permission to view this page.', 'uamswp-embedded-forms'), 403);
        }

        $origins = implode("\n", self::allowed_origins());

        // Read only to show the saved notice after the redirect; nothing is changed, so no nonce applies.
        $saved = isset($_GET['updated']); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <?php if ($saved) { ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Settings saved.', 'uamswp-embedded-forms'); ?></p></div>
            <?php } ?>
            <p><?php esc_html_e('The UAMS Embedded Form blocks only embed forms from these origins. Enter one per line, as a host (forms.example.org) or a URL; only https is accepted, and anything after the host is dropped.', 'uamswp-embedded-forms'); ?></p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>">
                <?php wp_nonce_field(self::ACTION, self::NONCE); ?>
                <p>
                    <label for="uamswp-embedded-forms-origins"><?php esc_html_e('Allowed origins', 'uamswp-embedded-forms'); ?></label><br>
                    <textarea id="uamswp-embedded-forms-origins" name="<?php echo esc_attr(self::FIELD); ?>" class="large-text code" rows="8"><?php echo esc_textarea($origins); ?></textarea>
                </p>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Save the form: capability first, then the nonce, then the sanitized list.
     */
    public static function handle_save(): void
    {
        if (! current_user_can(self::capability())) {
            wp_die(esc_html__('You do not have permission to do that.', 'uamswp-embedded-forms'), 403);
        }

        check_admin_referer(self::ACTION, self::NONCE);

        // The nonce was verified by check_admin_referer() above; Origins::parse_list() keeps only well-formed https origins.
        $posted = isset($_POST[self::FIELD]) ? wp_unslash($_POST[self::FIELD]) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized on the next line, once known to be a string.
        // A field posted as an array is not a list anyone typed, so it saves as empty.
        $submitted = is_string($posted) ? sanitize_textarea_field($posted) : '';

        update_site_option(self::OPTION, Origins::parse_list($submitted));

        wp_safe_redirect(add_query_arg('updated', '1', self::page_url()));
        exit;
    }
}
