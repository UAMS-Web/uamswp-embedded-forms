<?php

/**
 * UAMSWeb\EmbeddedForms\AllowedBlocks, with WordPress mocked.
 *
 * The filter names and the template slug are the theme's, so they are written
 * out here (and in PluginTest) and not read from the class.
 *
 * @see includes/AllowedBlocks.php
 */

declare(strict_types=1);

use UAMSWeb\EmbeddedForms\AllowedBlocks;

use function Brain\Monkey\Functions\when;

function editorContextFor(?object $post): object
{
    return (object) ['post' => $post];
}

it('adds the inline block to the section list once', function (array $blocks, array $expected): void {
    expect(AllowedBlocks::section($blocks))->toBe($expected);
})->with([
    'missing' => [['core/paragraph'], ['core/paragraph', 'uamswp/embedded-form']],
    'present' => [['uamswp/embedded-form'], ['uamswp/embedded-form']],
    'only loosely equal' => [[true], [true, 'uamswp/embedded-form']],
]);

it('leaves a section value that is not a list alone', function (mixed $value): void {
    expect(AllowedBlocks::section($value))->toBe($value);
})->with([null, true, 'text']);

it('adds the module block on a marketing page', function (): void {
    $post = Mockery::mock('WP_Post');
    when('get_page_template_slug')->alias(static fn (mixed $asked): string => $asked === $post ? 'templates/marketing.php' : '');

    expect(AllowedBlocks::marketing(['core/paragraph'], editorContextFor($post)))
        ->toBe(['core/paragraph', 'uamswp/embedded-form-module']);
    expect(AllowedBlocks::marketing(true, editorContextFor($post)))->toBeTrue();
});

it('changes nothing on another template', function (): void {
    when('get_page_template_slug')->justReturn('templates/modules.php');

    expect(AllowedBlocks::marketing(['core/paragraph'], editorContextFor(Mockery::mock('WP_Post'))))
        ->toBe(['core/paragraph']);
});

it('changes nothing without a post', function (mixed $context): void {
    when('get_page_template_slug')->justReturn('templates/marketing.php');

    expect(AllowedBlocks::marketing(['core/paragraph'], $context))->toBe(['core/paragraph']);
})->with([
    'no context' => [null],
    'no post' => [editorContextFor(null)],
    'not a post' => [editorContextFor(new stdClass)],
]);
