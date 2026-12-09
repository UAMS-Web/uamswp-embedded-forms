<?php

/**
 * A class that breaks the architecture rules on purpose.
 *
 * The architecture tests in tests/Unit/ArchTest.php point their controls at it:
 * a rule that does not fail here could not fail on a real violation either.
 * It is never loaded by the plugin and never shipped.
 */

declare(strict_types=1);

namespace UAMSWeb\EmbeddedForms\Tests\Fixtures;

class DebugLeak
{
    public function leak(string $value): void
    {
        var_dump($value);
    }
}
