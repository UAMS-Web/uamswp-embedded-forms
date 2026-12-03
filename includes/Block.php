<?php

/**
 * The Embedded Form block: a heading and an iframe that iframe-resizer sizes
 * to the form inside it.
 *
 * The block is dynamic, so the markup lives here and a change to it reaches
 * every saved block without a block validation error. The front-end scripts
 * load only on pages that render the block (block.json `viewScript`).
 */

declare(strict_types=1);

namespace UAMSWeb\EmbeddedForms;

defined('ABSPATH') || exit;

final class Block
{
    /** The block's name, as in block.json. */
    public const NAME = 'uamswp/embedded-form';

    /** The script handle of the bundled iframe-resizer parent library. */
    public const RESIZER_HANDLE = 'uamswp-embedded-forms-iframe-resizer';

    /** The version of the bundled iframe-resizer parent library. */
    public const RESIZER_VERSION = '5.5.9';

    /** The script handle that starts iframe-resizer on each block. */
    public const VIEW_HANDLE = 'uamswp-embedded-forms-view';

    /** The editor script handle. */
    public const EDITOR_HANDLE = 'uamswp-embedded-forms-editor';

    /**
     * Register the scripts and the block.
     */
    public static function register(): void
    {
        $url = plugin_dir_url(UAMSWP_EMBEDDED_FORMS_FILE);
        $dir = dirname(UAMSWP_EMBEDDED_FORMS_FILE);

        // Defined at run time from the header, so its type is checked before use.
        $version = is_string(UAMSWP_EMBEDDED_FORMS_VERSION) ? UAMSWP_EMBEDDED_FORMS_VERSION : null;

        wp_register_script(
            self::RESIZER_HANDLE,
            $url.'assets/vendor/iframe-resizer/iframe-resizer.parent.js',
            [],
            self::RESIZER_VERSION,
            ['in_footer' => true]
        );

        wp_register_script(
            self::VIEW_HANDLE,
            $url.'assets/js/view.js',
            [self::RESIZER_HANDLE],
            $version,
            ['in_footer' => true]
        );

        wp_register_script(
            self::EDITOR_HANDLE,
            $url.'assets/js/editor.js',
            ['wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n'],
            $version,
            ['in_footer' => true]
        );

        wp_add_inline_script(
            self::EDITOR_HANDLE,
            'window.uamswpEmbeddedForms = '.wp_json_encode(['allowedOrigins' => Settings::allowed_origins()]).';',
            'before'
        );

        wp_set_script_translations(self::EDITOR_HANDLE, 'uamswp-embedded-forms', $dir.'/languages');

        register_block_type($dir.'/blocks/embedded-form', [
            'render_callback' => [self::class, 'render'],
        ]);
    }

    /**
     * The block's markup, or nothing when its URL is missing or not from an
     * allowed origin. The fallback link is printed only when the block asks
     * for it.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function render(array $attributes): string
    {
        $url = $attributes['url'] ?? null;
        $origin = is_string($url) ? Origins::allowed_origin($url, Settings::allowed_origins()) : null;

        if ($origin === null) {
            // Editors see why in the block editor; visitors see nothing.
            return '';
        }

        $heading = isset($attributes['heading']) && is_string($attributes['heading']) ? trim($attributes['heading']) : '';
        $hide_heading = ! empty($attributes['hideHeading']);
        $level = isset($attributes['headingLevel']) && is_int($attributes['headingLevel'])
            ? max(2, min(6, $attributes['headingLevel']))
            : 2;

        $id = wp_unique_id('uamswp-embedded-form-');
        $title = $heading !== '' ? $heading : __('Embedded form', 'uamswp-embedded-forms');

        $parts = [];

        if ($heading !== '') {
            $classes = 'uamswp-embedded-form__heading'.($hide_heading ? ' uamswp-embedded-form__heading--hidden sr-only' : '');
            $parts[] = sprintf(
                '<h%1$d id="%2$s-heading" class="%3$s">%4$s</h%1$d>',
                $level,
                esc_attr($id),
                esc_attr($classes),
                esc_html($heading)
            );
        }

        $parts[] = sprintf(
            '<iframe id="%1$s" class="uamswp-embedded-form__frame" src="%2$s" title="%3$s" data-uamswp-embedded-form data-origin="%4$s"></iframe>',
            esc_attr($id),
            esc_url(Origins::embed_url($url)),
            esc_attr($title),
            esc_attr($origin)
        );

        if (! empty($attributes['showFallbackLink'])) {
            $parts[] = sprintf(
                '<p class="uamswp-embedded-form__fallback"><a href="%1$s" target="_blank" rel="noopener">%2$s</a></p>',
                esc_url($url),
                esc_html__('Trouble with the form? Open it in a new tab.', 'uamswp-embedded-forms')
            );
        }

        return sprintf(
            '<div %1$s>%2$s</div>',
            get_block_wrapper_attributes(['class' => 'uamswp-embedded-form']),
            implode('', $parts)
        );
    }
}
