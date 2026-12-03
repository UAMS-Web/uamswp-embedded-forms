<?php

/**
 * UAMSWeb\EmbeddedForms\Block::render(), with WordPress mocked.
 *
 * @see includes/Block.php
 */

declare(strict_types=1);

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
    when('get_block_wrapper_attributes')->alias(static fn (array $extra): string => 'class="wp-block-uamswp-embedded-form '.$extra['class'].'"');
});

it('renders nothing without a URL or for an origin not on the list', function (array $attributes): void {
    expect(Block::render($attributes))->toBe('');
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
    ]);

    expect($html)
        ->toContain('<h3 id="uamswp-embedded-form-1-heading" class="uamswp-embedded-form__heading">Referral form</h3>')
        ->toContain('src="https://forms.example.org/referral?utm_source=web&embedded"')
        ->toContain('title="Referral form"')
        ->toContain('data-origin="https://forms.example.org"')
        ->toContain('href="https://forms.example.org/referral?utm_source=web"');
});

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
