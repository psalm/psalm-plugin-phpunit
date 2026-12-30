<?php

// A test with a provider in its docblock and in an attribute

namespace DataProviders\DocblockAndAttributeProvider;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
    /**
     * @dataProvider provide
     */
    #[DataProvider('provide')]
    public function testSomething(int $number): void
    {
        $this->assertSame(1, $number);
    }

    /**
     * @return list<array{int}>
     * @psalm-pure
     */
    public static function provide(): array
    {
        return [[1]];
    }
}
