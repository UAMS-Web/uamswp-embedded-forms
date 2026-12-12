<?php

/**
 * The front-end script, run under Node with a stand-in page: the options it
 * gives iframe-resizer and what it does when the form answers.
 *
 * @see assets/js/view.js
 */

declare(strict_types=1);

// iframe-resizer's default sets scrolling="no" at once, which cuts off a form that never answers.
test('a frame scrolls until its form answers, and again after it moves to another page', function (): void {
    $harness = <<<'JS_WRAP'
    const make = () => ({ style: {}, attributes: {}, listeners: {}, getAttribute: () => 'https://forms.example.org', setAttribute(name, value) { this.attributes[name] = value; }, removeAttribute(name) { delete this.attributes[name]; }, addEventListener(name, listener) { this.listeners[name] = listener; } });
    const frames = [make(), make()];
    const options = [];
    global.window = { iframeResize: (given) => { options.push(given); } };
    global.document = { readyState: 'complete', querySelectorAll: () => frames };
    require(process.argv[1]);
    const state = () => frames.map((frame) => [frame.attributes.scrolling ?? null, frame.style.overflow ?? null]);
    const seen = { options: options.map((given) => given.scrolling), start: state() };
    options[0].onReady();
    seen.firstAnswers = state();
    frames[0].listeners.load();
    seen.firstLoad = state();
    frames[0].listeners.load();
    seen.laterLoad = state();
    console.log(JSON.stringify(seen));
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
            'options' => ['omit', 'omit'],
            'start' => [[null, null], [null, null]],
            'firstAnswers' => [['no', 'hidden'], [null, null]],
            'firstLoad' => [['no', 'hidden'], [null, null]],
            'laterLoad' => [[null, 'auto'], [null, null]],
        ]);
});
