<?php

/**
 * UAMSWeb\EmbeddedForms\Block, the inline block, with WordPress mocked.
 *
 * @see includes/Block.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMSWeb\EmbeddedForms\Block;
use UAMSWeb\EmbeddedForms\ModuleBlock;

use function Brain\Monkey\Functions\stubEscapeFunctions;
use function Brain\Monkey\Functions\stubTranslationFunctions;
use function Brain\Monkey\Functions\when;

beforeEach(function (): void {
    stubEscapeFunctions();
    stubTranslationFunctions();
    when('esc_url')->returnArg();
    when('get_site_option')->justReturn(['https://forms.example.org']);
    when('wp_unique_id')->justReturn('uamswp-embedded-form-1');
    when('get_block_wrapper_attributes')->alias(static fn (array $extra): string => 'class="wp-block-uamswp-embedded-form '.(is_string($extra['class']) ? $extra['class'] : '').'"'
        .(isset($extra['id']) && is_string($extra['id']) ? ' id="'.$extra['id'].'"' : ''));
});

it('registers the three scripts and both blocks', function (): void {
    definePluginConstants();

    when('plugin_dir_url')->justReturn('https://example.org/plugins/uamswp-embedded-forms/');
    when('wp_json_encode')->alias(static fn (mixed $value): string => (string) json_encode($value, JSON_UNESCAPED_SLASHES));

    $base = 'https://example.org/plugins/uamswp-embedded-forms/';
    $footer = ['in_footer' => true];

    Functions\expect('wp_register_script')->once()->with(Block::RESIZER_HANDLE, $base.'assets/vendor/iframe-resizer/iframe-resizer.parent.js', [], Block::RESIZER_VERSION, $footer);
    Functions\expect('wp_register_script')->once()->with(Block::VIEW_HANDLE, $base.'assets/js/view.js', [Block::RESIZER_HANDLE], UAMSWP_EMBEDDED_FORMS_VERSION, $footer);
    Functions\expect('wp_register_script')->once()->with(Block::EDITOR_HANDLE, $base.'assets/js/editor.js', ['wp-blocks', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-element', 'wp-hooks', 'wp-i18n'], UAMSWP_EMBEDDED_FORMS_VERSION, $footer);
    Functions\expect('wp_add_inline_script')->once()->with(Block::EDITOR_HANDLE, 'window.uamswpEmbeddedForms = {"allowedOrigins":["https://forms.example.org"]};', 'before');
    Functions\expect('wp_set_script_translations')->once()->with(Block::EDITOR_HANDLE, 'uamswp-embedded-forms', '/plugins/uamswp-embedded-forms/languages');
    Functions\expect('register_block_type')->once()->with('/plugins/uamswp-embedded-forms/blocks/embedded-form', ['render_callback' => [Block::class, 'render']]);
    Functions\expect('register_block_type')->once()->with('/plugins/uamswp-embedded-forms/blocks/embedded-form-module', ['render_callback' => [ModuleBlock::class, 'render']]);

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

it('renders the frame and the fallback link', function (): void {
    $html = Block::render([
        'url' => 'https://forms.example.org/referral?utm_source=web',
        'showFallbackLink' => true,
    ]);

    expect($html)
        ->toStartWith('<div class="wp-block-uamswp-embedded-form uamswp-embedded-form"><iframe id="uamswp-embedded-form-1" ')
        ->toContain('src="https://forms.example.org/referral?utm_source=web&embedded"')
        ->toContain('title="Embedded form"')
        ->toContain('data-origin="https://forms.example.org"')
        ->toContain('</iframe><p id="uamswp-embedded-form-1-fallback" class="uamswp-embedded-form__fallback"><a href="https://forms.example.org/referral?utm_source=web" ')
        ->toContain('Trouble with the form? Open it in a new tab.')
        ->toEndWith('</p></div>');
});

it('prints the fallback link hidden unless the block asks for it', function (array $attributes): void {
    $html = Block::render(['url' => 'https://forms.example.org/f'] + $attributes);

    expect($html)
        ->toMatch('/<iframe id="(uamswp-embedded-form-\d+)" [^>]*><\/iframe><p id="\1-fallback" class="uamswp-embedded-form__fallback" hidden><a href="https:\/\/forms\.example\.org\/f" /')
        ->toContain('Trouble with the form? Open it in a new tab.');
})->with([
    'not set' => [[]],
    'false' => [['showFallbackLink' => false]],
]);

it('puts a set anchor on the wrapper, and no id otherwise', function (mixed $anchor, string $start): void {
    expect(Block::render(['url' => 'https://forms.example.org/f', 'anchor' => $anchor]))
        ->toStartWith('<div class="wp-block-uamswp-embedded-form uamswp-embedded-form"'.$start.'><iframe ');
})->with([
    'set' => ['refer', ' id="refer"'],
    'empty' => ['', ''],
    'not text' => [7, ''],
]);

it('renders a block saved before the split: no heading, the same form and link setting', function (bool $link): void {
    $html = Block::render([
        'url' => 'https://forms.example.org/f',
        'heading' => 'Referral form',
        'headingLevel' => 3,
        'hideHeading' => true,
        'showFallbackLink' => $link,
    ]);

    expect($html)->toContain('src="https://forms.example.org/f?embedded"');
    expect($html)->not->toContain('<h');
    expect($html)->not->toContain('Referral form');
    expect(str_contains($html, 'class="uamswp-embedded-form__fallback" hidden>'))->toBe(! $link);
})->with([true, false]);

it('starts the frame at a height within bounds, in both blocks', function (mixed $height, int $pixels): void {
    $attributes = ['url' => 'https://forms.example.org/f', 'startingHeight' => $height];
    $style = ' data-origin="https://forms.example.org" style="height: '.$pixels.'px;"></iframe>';

    expect(Block::render($attributes))->toContain($style);
    expect(ModuleBlock::render($attributes))->toContain($style);
})->with([
    'the lowest' => [200, 200],
    'in between' => [640, 640],
    'the highest' => [5000, 5000],
    'digits as text' => ['640', 640],
]);

it('leaves the frame to the stylesheet with no height or an unusable one', function (array $height): void {
    $attributes = ['url' => 'https://forms.example.org/f'] + $height;
    $frame = ' data-origin="https://forms.example.org"></iframe>';

    expect(Block::render($attributes))->toContain($frame);
    expect(ModuleBlock::render($attributes))->toContain($frame);
})->with([
    'not set' => [[]],
    'below the lowest' => [['startingHeight' => 199]],
    'above the highest' => [['startingHeight' => 5001]],
    'zero' => [['startingHeight' => 0]],
    'negative' => [['startingHeight' => -600]],
    'a fraction' => [['startingHeight' => 600.5]],
    'a unit' => [['startingHeight' => '600px']],
    'markup' => [['startingHeight' => '600;" onload="alert(1)']],
    'true' => [['startingHeight' => true]],
    'a list' => [['startingHeight' => [600]]],
]);
