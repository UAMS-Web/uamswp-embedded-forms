<?php

/**
 * UAMSWeb\EmbeddedForms\ModuleBlock::render(), with WordPress mocked.
 *
 * @see includes/ModuleBlock.php
 */

declare(strict_types=1);

use UAMSWeb\EmbeddedForms\ModuleBlock;

use function Brain\Monkey\Functions\stubEscapeFunctions;
use function Brain\Monkey\Functions\stubTranslationFunctions;
use function Brain\Monkey\Functions\when;

beforeEach(function (): void {
    stubEscapeFunctions();
    stubTranslationFunctions();
    when('esc_url')->returnArg();
    when('get_site_option')->justReturn(['https://forms.example.org']);
    when('wp_unique_id')->alias(static fn (string $prefix): string => $prefix.'1');
    // Prints what it is given, so a test reads exactly what the block asked for.
    when('get_block_wrapper_attributes')->alias(static function (array $extra): string {
        $pairs = [];

        foreach ($extra as $name => $value) {
            $pairs[] = $name.'="'.(is_string($value) ? $value : '').'"';
        }

        return implode(' ', $pairs);
    });
});

const MODULE_URL = 'https://forms.example.org/f';

it('renders nothing without a URL or for an origin not on the list', function (array $attributes): void {
    expect(ModuleBlock::render(['heading' => 'H'] + array_filter($attributes, is_string(...), ARRAY_FILTER_USE_KEY)))->toBe('');
})->with([
    'no URL' => [[]],
    'not listed' => [['url' => 'https://evil.example.org/form']],
]);

it('renders the module structure with the form where the cards sit', function (): void {
    $html = ModuleBlock::render(['url' => MODULE_URL, 'heading' => 'Refer', 'description' => 'About it', 'align' => 'full', 'background' => 'bg-gray']);

    expect($html)
        ->toStartWith('<section class="uams-module uamswp-embedded-form-module alignfull bg-gray" id="embedded-form-module-1" aria-label="Refer">'
            .'<div class="container-fluid"><div class="row">'
            .'<div class="col-12"><h2 class="module-title"><span class="title">Refer</span></h2><div class="module-description"><p>About it</p></div></div>'
            .'<div class="col-12"><iframe id="uamswp-embedded-form-1" ')
        ->toContain('title="Refer"')
        ->toEndWith('</iframe></div></div></div></section>');
});

it('prints the fallback link only when asked', function (): void {
    $with = ModuleBlock::render(['url' => MODULE_URL, 'showFallbackLink' => true]);
    $without = ModuleBlock::render(['url' => MODULE_URL]);

    expect($with)->toContain('</iframe><p class="uamswp-embedded-form__fallback">');
    expect($with)->toEndWith('</p></div></div></div></section>');
    expect($without)->not->toContain('uamswp-embedded-form__fallback');
});

it('shows a visible heading with no hiding classes', function (): void {
    expect(ModuleBlock::render(['url' => MODULE_URL, 'heading' => 'H', 'hideHeading' => false]))->not->toContain('sr-only');
});

it('hides the whole column when a hidden heading has no description', function (): void {
    expect(ModuleBlock::render(['url' => MODULE_URL, 'heading' => 'H', 'hideHeading' => true]))
        ->toContain('<div class="col-12 uamswp-embedded-form-module__hidden sr-only"><h2 class="module-title"><span class="title">H</span></h2></div>');
});

it('hides only the heading when there is a description to show', function (): void {
    expect(ModuleBlock::render(['url' => MODULE_URL, 'heading' => 'H', 'description' => 'D', 'hideHeading' => true]))
        ->toContain('<div class="col-12"><h2 class="module-title uamswp-embedded-form-module__hidden sr-only"><span class="title">H</span></h2><div class="module-description"><p>D</p></div></div>');
});

it('prints no heading column, label or empty heading without a heading and a description', function (): void {
    $html = ModuleBlock::render(['url' => MODULE_URL, 'heading' => '   ']);

    expect($html)->toContain('<div class="row"><div class="col-12"><iframe ');
    expect($html)->toContain('title="Embedded form"');
    expect($html)->not->toContain('<h2');
    expect($html)->not->toContain('aria-label');
});

it('prints a description without a heading', function (): void {
    $html = ModuleBlock::render(['url' => MODULE_URL, 'description' => '  D  ']);

    expect($html)->toContain('<div class="col-12"><div class="module-description"><p>D</p></div></div>');
    expect($html)->not->toContain('<h2');
});

it('prefers the anchor to a generated id and trims the heading', function (): void {
    expect(ModuleBlock::render(['url' => MODULE_URL, 'heading' => ' H ', 'anchor' => 'refer']))
        ->toContain(' id="refer" aria-label="H">');
});

it('keeps the background to the theme\'s three classes', function (mixed $background, string $class): void {
    expect(ModuleBlock::render(['url' => MODULE_URL, 'background' => $background]))
        ->toStartWith('<section class="uams-module uamswp-embedded-form-module '.$class.'" ');
})->with([
    'not set' => [null, 'bg-auto'],
    'white' => ['bg-white', 'bg-white'],
    'unknown' => ['bg-red', 'bg-auto'],
    'not text' => [true, 'bg-auto'],
]);

it('escapes the heading and the description', function (): void {
    $html = ModuleBlock::render(['url' => MODULE_URL, 'heading' => '<script>x</script>', 'description' => '<script>y</script>']);

    expect($html)->not->toContain('<script>x');
    expect($html)->not->toContain('<script>y');
});
