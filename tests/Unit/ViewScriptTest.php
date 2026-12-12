<?php

/**
 * The front-end script's options, read as text: the Unit suite runs no JavaScript.
 *
 * @see assets/js/view.js
 */

declare(strict_types=1);

// iframe-resizer's default sets scrolling="no" at once, which cuts off a form that never answers.
test('the view script leaves an unanswered frame scrollable', function (): void {
    $script = (string) file_get_contents(dirname(__DIR__, 2).'/assets/js/view.js');

    expect($script)->toContain("scrolling: 'omit',");
});
