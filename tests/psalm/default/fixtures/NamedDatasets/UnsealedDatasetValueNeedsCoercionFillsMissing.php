<?php

// An unsealed dataset may fill a missing parameter with a value that needs a coercion

namespace NamedDatasets\UnsealedDatasetValueNeedsCoercionFillsMissing;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
    /**
     * @return iterable<int, array{a: int, ...<string, int>}>
     * @psalm-pure
     */
    public static function provide(): iterable
    {
        yield ['a' => 1, 'b' => 2];
    }

    /** @param positive-int $b */
    #[DataProvider('provide')]
    public function testSomething(int $a, int $b): void
    {
        self::assertNotSame($a, $b);
    }
}
