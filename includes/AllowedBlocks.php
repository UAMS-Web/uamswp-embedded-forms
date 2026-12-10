<?php

/**
 * Adds the plugin's blocks to the `uams-2020` theme's two block allow lists.
 *
 * The names the filters rely on belong to the theme: the
 * `uamswp_section_allowed_blocks` filter (`lib/blocks.php`) and the
 * `templates/marketing.php` page template (`functions.php`). Each callback
 * leaves a list it does not understand as it is.
 */

declare(strict_types=1);

namespace UAMSWeb\EmbeddedForms;

defined('ABSPATH') || exit;

final class AllowedBlocks
{
    /** The theme's marketing landing page template. */
    public const MARKETING_TEMPLATE = 'templates/marketing.php';

    /**
     * The blocks a UAMS Section may hold, with the inline block added.
     *
     * The theme also merges this list into the marketing template's list, so
     * the inline block can be inserted at the top level of a marketing page too.
     */
    public static function section(mixed $blocks): mixed
    {
        return self::with($blocks, Block::NAME);
    }

    /**
     * The editor's allowed blocks, with the module block added on a page using
     * the marketing template. A `true` (everything allowed) is left alone.
     */
    public static function marketing(mixed $allowed, mixed $context): mixed
    {
        $post = is_object($context) ? ($context->post ?? null) : null;

        if (! $post instanceof \WP_Post || get_page_template_slug($post) !== self::MARKETING_TEMPLATE) {
            return $allowed;
        }

        return self::with($allowed, ModuleBlock::NAME);
    }

    /**
     * The list with the name appended once, or the value unchanged when it is
     * not a list.
     */
    private static function with(mixed $blocks, string $name): mixed
    {
        if (! is_array($blocks) || in_array($name, $blocks, true)) {
            return $blocks;
        }

        $blocks[] = $name;

        return $blocks;
    }
}
