<?php

// A nullable union dataset value is possibly invalid when the only part that may fit needs a coercion

namespace Datasets\NullableUnionDatasetValuePartNeedsCoercion;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
    /**
     * @return iterable<int, array{int|string|null}>
     * @psalm-pure
     */
    public static function provide(): iterable
    {
        yield [1];
    }

    /** @param positive-int $value */
    // error: PossiblyInvalidArgument "Argument 1 of Datasets\NullableUnionDatasetValuePartNeedsCoercion\MyTestCase::testSomething expects int<1, max>, int|null|string provided"
    #[DataProvider('provide')]
    public function testSomething(int $value): void
    {
        self::assertNotSame(0, $value);
    }
}
