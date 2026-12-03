<?php

/**
 * UAMSWeb\EmbeddedForms\Block::render(), with WordPress mocked.
 *
 * @see includes/Block.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMSWeb\EmbeddedForms\Block;

use function Brain\Monkey\Functions\stubEscapeFunctions;
use function Brain\Monkey\Functions\stubTranslationFunctions;
use function Brain\Monkey\Functions\when;

beforeEach(function (): void {
    stubEscapeFunctions();
    stubTranslationFunctions();
    when('esc_url')->returnArg();
    when('get_site_option')->justReturn(['https://forms.example.org']);
    when('wp_unique_id')->justReturn('uamswp-embedded-form-1');
    when('get_block_wrapper_attributes')->alias(static fn (array $extra): string => 'class="wp-block-uamswp-embedded-form '.(is_string($extra['class']) ? $extra['class'] : '').'"');
});

it('registers the three scripts and the block', function (): void {
    definePluginConstants();

    when('plugin_dir_url')->justReturn('https://example.org/plugins/uamswp-embedded-forms/');
    when('wp_json_encode')->alias(static fn (mixed $value): string => (string) json_encode($value, JSON_UNESCAPED_SLASHES));

    $base = 'https://example.org/plugins/uamswp-embedded-forms/';
    $footer = ['in_footer' => true];

    Functions\expect('wp_register_script')->once()->with(Block::RESIZER_HANDLE, $base.'assets/vendor/iframe-resizer/iframe-resizer.parent.js', [], Block::RESIZER_VERSION, $footer);
    Functions\expect('wp_register_script')->once()->with(Block::VIEW_HANDLE, $base.'assets/js/view.js', [Block::RESIZER_HANDLE], UAMSWP_EMBEDDED_FORMS_VERSION, $footer);
    Functions\expect('wp_register_script')->once()->with(Block::EDITOR_HANDLE, $base.'assets/js/editor.js', ['wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n'], UAMSWP_EMBEDDED_FORMS_VERSION, $footer);
    Functions\expect('wp_add_inline_script')->once()->with(Block::EDITOR_HANDLE, 'window.uamswpEmbeddedForms = {"allowedOrigins":["https://forms.example.org"]};', 'before');
    Functions\expect('wp_set_script_translations')->once()->with(Block::EDITOR_HANDLE, 'uamswp-embedded-forms', '/plugins/uamswp-embedded-forms/languages');
    Functions\expect('register_block_type')->once()->with('/plugins/uamswp-embedded-forms/blocks/embedded-form', ['render_callback' => [Block::class, 'render']]);

    Block::register();
});

it('renders nothing without a URL or for an origin not on the list', function (array $attributes): void {
    // Block::render() takes attributes keyed by name, and a dataset array is only `array`.
    expect(Block::render(array_filter($attributes, is_string(...), ARRAY_FILTER_USE_KEY)))->toBe('');
})->with([
    'no URL' => [[]],
    'not listed' => [['url' => 'https://evil.example.org/form']],
    'http' => [['url' => 'http://forms.example.org/form']],
    'not a string' => [['url' => ['https://forms.example.org/form']]],
]);

it('renders the heading, the frame and the fallback link', function (): void {
    $html = Block::render([
        'url' => 'https://forms.example.org/referral?utm_source=web',
        'heading' => 'Referral form',
        'headingLevel' => 3,
        'showFallbackLink' => true,
    ]);

    expect($html)
        ->toContain('<h3 id="uamswp-embedded-form-1-heading" class="uamswp-embedded-form__heading">Referral form</h3>')
        ->toContain('src="https://forms.example.org/referral?utm_source=web&embedded"')
        ->toContain('title="Referral form"')
        ->toContain('data-origin="https://forms.example.org"')
        ->toContain('href="https://forms.example.org/referral?utm_source=web"')
        ->toContain('Trouble with the form? Open it in a new tab.');
});

it('leaves the fallback link out unless the block asks for it', function (array $attributes): void {
    $html = Block::render(['url' => 'https://forms.example.org/f'] + $attributes);

    expect($html)->not->toContain('uamswp-embedded-form__fallback');
    expect($html)->not->toContain('Trouble with the form?');
})->with([
    'not set' => [[]],
    'false' => [['showFallbackLink' => false]],
]);

it('hides the heading on screen but keeps it for screen readers', function (): void {
    $html = Block::render(['url' => 'https://forms.example.org/f', 'heading' => 'Form', 'hideHeading' => true]);

    expect($html)->toContain('class="uamswp-embedded-form__heading uamswp-embedded-form__heading--hidden sr-only"');
});

it('names the frame even without a heading, and prints no empty heading', function (): void {
    $html = Block::render(['url' => 'https://forms.example.org/f']);

    expect($html)->not->toContain('<h2')->toContain('title="Embedded form"');
});

it('keeps the heading level between 2 and 6', function (int $level, string $tag): void {
    expect(Block::render(['url' => 'https://forms.example.org/f', 'heading' => 'H', 'headingLevel' => $level]))->toContain('<'.$tag.' ');
})->with([
    'too low' => [1, 'h2'],
    'too high' => [9, 'h6'],
    'in range' => [4, 'h4'],
]);

it('falls back to h2 when the level is not an integer', function (): void {
    expect(Block::render(['url' => 'https://forms.example.org/f', 'heading' => 'H', 'headingLevel' => '4']))->toContain('<h2 ');
});

it('shows the heading when it is not hidden', function (): void {
    expect(Block::render(['url' => 'https://forms.example.org/f', 'heading' => 'H', 'hideHeading' => false]))->not->toContain('sr-only');
});

it('escapes the heading', function (): void {
    $html = Block::render(['url' => 'https://forms.example.org/f', 'heading' => '<script>x</script>']);

    expect($html)->not->toContain('<script>');
});

it('wraps the heading, the frame and the link in that order', function (): void {
    $html = Block::render(['url' => 'https://forms.example.org/f', 'heading' => 'Form', 'showFallbackLink' => true]);

    expect($html)
        ->toStartWith('<div class="wp-block-uamswp-embedded-form uamswp-embedded-form"><h2 ')
        ->toContain('</h2><iframe ')
        ->toContain('</iframe><p class="uamswp-embedded-form__fallback">')
        ->toEndWith('</p></div>');
});

it('starts with the frame when there is no heading, and ends with it when there is no link', function (): void {
    expect(Block::render(['url' => 'https://forms.example.org/f']))
        ->toStartWith('<div class="wp-block-uamswp-embedded-form uamswp-embedded-form"><iframe ')
        ->toEndWith('</iframe></div>');
});

it('treats a heading of only spaces as no heading', function (): void {
    $html = Block::render(['url' => 'https://forms.example.org/f', 'heading' => '   ']);

    expect($html)->not->toContain('<h2')->toContain('title="Embedded form"');
});
