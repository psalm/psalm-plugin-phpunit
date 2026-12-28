<?php

// A union dataset value stays invalid when none of its parts may fit, not even with a coercion

namespace Datasets\UnionDatasetValueWithoutFittingPartStaysInvalid;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
    /**
     * @return iterable<int, array{float|string}>
     * @psalm-pure
     */
    public static function provide(): iterable
    {
        yield ['1'];
    }

    /** @param positive-int $value */
    // error: InvalidArgument "Argument 1 of Datasets\UnionDatasetValueWithoutFittingPartStaysInvalid\MyTestCase::testSomething expects int<1, max>, float|string provided"
    #[DataProvider('provide')]
    public function testSomething(int $value): void
    {
        self::assertNotSame(0, $value);
    }
}
