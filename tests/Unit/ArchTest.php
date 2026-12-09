<?php

/**
 * Architecture rules for the plugin's classes under includes/.
 *
 * Each rule is paired with a control that points the same expectation at
 * tests/Fixtures/DebugLeak.php, which breaks it on purpose. A control marked
 * fails() passes only while the rule still fails there, so a rule that stopped
 * seeing code would turn its control red instead of passing silently.
 *
 * Static analysis of the files Composer maps to the namespace (composer.json,
 * autoload-dev). Limits: it reads classes only, so uamswp-embedded-forms.php and
 * uninstall.php are outside it, and it sees a function call only when the function
 * exists in the test process, so it cannot ban WordPress functions.
 */

declare(strict_types=1);

use UAMSWeb\EmbeddedForms\Tests\Fixtures\DebugLeak;

const ARCH_NAMESPACE = 'UAMSWeb\EmbeddedForms';
const ARCH_FIXTURE = DebugLeak::class;
const ARCH_DEBUG_FUNCTIONS = ['var_dump', 'print_r', 'var_export', 'dd', 'dump', 'ray', 'error_log', 'eval', 'die'];

arch('shipped code leaves no debugging call or eval behind', function (): void {
    expect(ARCH_NAMESPACE)->not->toUse(ARCH_DEBUG_FUNCTIONS);
});

arch('control: the debugging-call rule fails on the fixture', function (): void {
    expect(ARCH_FIXTURE)->not->toUse(ARCH_DEBUG_FUNCTIONS);
})->fails();

arch('every shipped class is final', function (): void {
    expect(ARCH_NAMESPACE)->classes->toBeFinal();
});

arch('control: the final-class rule fails on the fixture', function (): void {
    expect(ARCH_FIXTURE)->classes->toBeFinal();
})->fails();
