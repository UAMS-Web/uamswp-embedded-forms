<?php

/**
 * The UAMS Embedded Form (Inline) block: an iframe that iframe-resizer sizes to the
 * form inside it. This class also registers the scripts both blocks share and
 * the module block (ModuleBlock).
 *
 * The blocks are dynamic, so the markup lives here and a change to it reaches
 * every saved block without a block validation error. The front-end scripts
 * load only on pages that render the block (block.json `viewScript`).
 */

declare(strict_types=1);

namespace UAMSWeb\EmbeddedForms;

defined('ABSPATH') || exit;

final class Block
{
    /** The lowest starting height a block may set for its frame, in pixels. */
    public const MIN_STARTING_HEIGHT = 200;

    /** The highest starting height a block may set for its frame, in pixels. */
    public const MAX_STARTING_HEIGHT = 5000;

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
     * Register the scripts and both blocks.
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
            ['wp-blocks', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-element', 'wp-hooks', 'wp-i18n'],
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

        register_block_type($dir.'/blocks/embedded-form-module', [
            'render_callback' => [ModuleBlock::class, 'render'],
        ]);
    }

    /**
     * The inline block's markup: the form and its fallback link. Nothing when its URL is missing or not from an allowed origin.
     *
     * A block saved before 0.3.0 still carries `heading`, `headingLevel` and
     * `hideHeading`; they are ignored.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function render(array $attributes): string
    {
        $form = self::form($attributes, __('Embedded form', 'uamswp-embedded-forms'));

        if ($form === '') {
            // Editors see why in the block editor; visitors see nothing.
            return '';
        }

        $wrapper = ['class' => 'uamswp-embedded-form'];
        $anchor = $attributes['anchor'] ?? null;

        // WordPress 7.0 prints the anchor itself; 6.8 and 6.9 do not.
        if (is_string($anchor) && $anchor !== '') {
            $wrapper['id'] = $anchor;
        }

        return sprintf(
            '<div %1$s>%2$s</div>',
            get_block_wrapper_attributes($wrapper),
            $form
        );
    }

    /**
     * The iframe and the fallback link: what both blocks put around their own
     * markup. Unless the block asks for the link, it is printed hidden, for
     * view.js to show when the form does not answer. Empty when the URL is
     * missing or not from an allowed origin.
     *
     * A `startingHeight` within bounds is the frame's height until the form
     * answers, and the only height of one that never does. Without it the
     * stylesheet's default applies.
     *
     * @param  array<string, mixed>  $attributes
     * @param  string  $title  The frame's starting title.
     */
    public static function form(array $attributes, string $title): string
    {
        $url = $attributes['url'] ?? null;
        $origin = is_string($url) ? Origins::allowed_origin($url, Settings::allowed_origins()) : null;

        if ($origin === null) {
            return '';
        }

        $id = wp_unique_id('uamswp-embedded-form-');
        $height = filter_var($attributes['startingHeight'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => self::MIN_STARTING_HEIGHT, 'max_range' => self::MAX_STARTING_HEIGHT],
        ]);

        $html = sprintf(
            '<iframe id="%1$s" class="uamswp-embedded-form__frame" src="%2$s" title="%3$s" data-uamswp-embedded-form data-origin="%4$s"%5$s></iframe>',
            esc_attr($id),
            esc_url(Origins::embed_url($url)),
            esc_attr($title),
            esc_attr($origin),
            $height === false ? '' : sprintf(' style="height: %dpx;"', $height)
        );

        return $html.sprintf(
            '<p id="%1$s-fallback" class="uamswp-embedded-form__fallback"%2$s><a href="%3$s" target="_blank" rel="noopener">%4$s</a></p>',
            esc_attr($id),
            empty($attributes['showFallbackLink']) ? ' hidden' : '',
            esc_url($url),
            esc_html__('Trouble with the form? Open it in a new tab.', 'uamswp-embedded-forms')
        );
    }
}
