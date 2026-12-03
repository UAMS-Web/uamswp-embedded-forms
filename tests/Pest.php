<?php

/**
 * Pest configuration, for the Unit suite.
 *
 * The Integration suite is class-based PHPUnit 9.6 under tests/Integration, run
 * from its own Composer setup; Pest never loads it.
 */

declare(strict_types=1);

use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;

use function Brain\Monkey\setUp;
use function Brain\Monkey\tearDown;

/*
 * Brain Monkey around every test.
 *
 * setUp() defines WordPress' hook functions and arms Patchwork; tearDown()
 * verifies every expectation the test set (a `->once()` that never happened
 * fails here) and removes every mock, so nothing leaks into the next test.
 *
 * The Mockery trait: Brain Monkey's expectations are Mockery expectations,
 * which PHPUnit does not count. Without the trait, a test whose only check is
 * `Functions\expect(...)->once()` reports as risky, and failOnRisky fails it.
 */
uses(MockeryPHPUnitIntegration::class)
    ->beforeEach(function (): void {
        setUp();
    })
    ->afterEach(function (): void {
        tearDown();
    })
    ->in('Unit');

/**
 * Define the main file's constants, which the Unit suite never loads.
 *
 * Through variables, so PHPStan keeps the main file's definitions: a literal
 * define() here would give the constant a second type, and which one PHPStan
 * took would depend on the files it was given.
 */
function definePluginConstants(): void
{
    $constants = [
        'UAMSWP_EMBEDDED_FORMS_FILE' => '/plugins/uamswp-embedded-forms/uamswp-embedded-forms.php',
        'UAMSWP_EMBEDDED_FORMS_VERSION' => '0.1.0',
    ];

    foreach ($constants as $name => $value) {
        if (! defined($name)) {
            define($name, $value);
        }
    }
}
