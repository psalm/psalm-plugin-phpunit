<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Tests;

use AliesDev\PsalmTester\PsalmPhptTestCase;

/** Issues on lines an `// error:` marker cannot address, see tests/README.md. */
final class PhptTest extends PsalmPhptTestCase
{
    protected static function phptDirectory(): string
    {
        return __DIR__ . '/phpt';
    }
}
