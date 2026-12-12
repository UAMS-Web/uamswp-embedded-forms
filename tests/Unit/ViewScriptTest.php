<?php

/**
 * The front-end script, run under Node with a stand-in page: the options it
 * gives iframe-resizer and what it does when the form answers.
 *
 * @see assets/js/view.js
 */

declare(strict_types=1);

// iframe-resizer's default sets scrolling="no" at once, which cuts off a form that never answers.
test('a frame keeps its scrolling until its form answers', function (): void {
    $harness = <<<'JS_WRAP'
    const frame = { style: {}, attributes: {}, getAttribute: () => 'https://forms.example.org', setAttribute(name, value) { this.attributes[name] = value; } };
    const seen = {};
    global.window = { iframeResize: (options) => { seen.options = options; } };
    global.document = { readyState: 'complete', querySelectorAll: () => [frame] };
    require(process.argv[1]);
    const snapshot = () => ({ attributes: { ...frame.attributes }, style: { ...frame.style } });
    const before = snapshot();
    seen.options.onReady(frame);
    console.log(JSON.stringify({ scrolling: seen.options.scrolling, before, after: snapshot() }));
    JS_WRAP;

    $process = proc_open(
        ['node', '-e', $harness, dirname(__DIR__, 2).'/assets/js/view.js'],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes
    );

    if ($process === false) {
        throw new RuntimeException('Node could not be started.');
    }

    $output = (string) stream_get_contents($pipes[1]);
    $errors = (string) stream_get_contents($pipes[2]);

    expect(proc_close($process))->toBe(0, $errors)
        ->and(json_decode($output, true))->toBe([
            'scrolling' => 'omit',
            'before' => ['attributes' => [], 'style' => []],
            'after' => ['attributes' => ['scrolling' => 'no'], 'style' => ['overflow' => 'hidden']],
        ]);
});
