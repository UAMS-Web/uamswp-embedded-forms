<?php

/**
 * The UAMS Embedded Form block: a landing page module with a heading, a
 * description, a background color and a form.
 *
 * The markup follows the `uams-2020` theme's Stacked Image & Text block
 * (`blocks/stacked.php`), with the form where that block's cards sit, so the
 * theme's module styles apply to it.
 */

declare(strict_types=1);

namespace UAMSWeb\EmbeddedForms;

defined('ABSPATH') || exit;

final class ModuleBlock
{
    /** The block's name, as in block.json. */
    public const NAME = 'uamswp/embedded-form-module';

    /** The background color classes the theme's modules take. The first is the default. */
    public const BACKGROUNDS = ['bg-auto', 'bg-white', 'bg-gray'];

    /**
     * The module's markup, or nothing when its URL is missing or not from an
     * allowed origin.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function render(array $attributes): string
    {
        $heading = self::text($attributes, 'heading');
        $description = self::text($attributes, 'description');
        $form = Block::form($attributes, $heading !== '' ? $heading : __('Embedded form', 'uamswp-embedded-forms'));

        if ($form === '') {
            // Editors see why in the block editor; visitors see nothing.
            return '';
        }

        $background = self::text($attributes, 'background');
        $align = self::text($attributes, 'align');
        $anchor = self::text($attributes, 'anchor');

        $wrapper = [
            'class' => implode(' ', array_filter([
                'uams-module',
                'uamswp-embedded-form-module',
                $align === '' ? '' : 'align'.$align,
                in_array($background, self::BACKGROUNDS, true) ? $background : self::BACKGROUNDS[0],
            ])),
            'id' => $anchor !== '' ? $anchor : wp_unique_id('embedded-form-module-'),
        ];

        if ($heading !== '') {
            $wrapper['aria-label'] = $heading;
        }

        return sprintf(
            '<section %1$s><div class="container-fluid"><div class="row">%2$s<div class="col-12">%3$s</div></div></div></section>',
            get_block_wrapper_attributes($wrapper),
            self::header($heading, $description, ! empty($attributes['hideHeading'])),
            $form
        );
    }

    /**
     * The heading and description column, as the theme prints it: a hidden
     * heading hides the whole column when there is no description to show.
     * Nothing when the block has neither.
     */
    private static function header(string $heading, string $description, bool $hidden): string
    {
        if ($heading === '' && $description === '') {
            return '';
        }

        $hide_column = $hidden && $description === '';
        $title = '';

        if ($heading !== '') {
            $title = sprintf(
                '<h2 class="module-title%1$s"><span class="title">%2$s</span></h2>',
                $hidden && $description !== '' ? ' uamswp-embedded-form-module__hidden sr-only' : '',
                esc_html($heading)
            );
        }

        return sprintf(
            '<div class="col-12%1$s">%2$s%3$s</div>',
            $hide_column ? ' uamswp-embedded-form-module__hidden sr-only' : '',
            $title,
            $description !== '' ? '<div class="module-description"><p>'.esc_html($description).'</p></div>' : ''
        );
    }

    /**
     * A text attribute, trimmed, or an empty string when it is not text.
     *
     * @param  array<string, mixed>  $attributes
     */
    private static function text(array $attributes, string $name): string
    {
        $value = $attributes[$name] ?? null;

        return is_string($value) ? trim($value) : '';
    }
}
