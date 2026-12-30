<?php

// Docblock tags of parents and traits are read

namespace DocblockMetadata\InheritedDocblockTagsAreRead;

use PHPUnit\Framework\TestCase;

trait ProvidesNames
{
    /**
     * @dataProvider names
     */
    public function testName(string $name): void
    {
        $this->assertSame('a', $name);
    }

    /**
     * @return list<array{string}>
     * @psalm-pure
     */
    public function names(): array
    {
        return [['a']];
    }
}

abstract class NumberTestCase extends TestCase
{
    /**
     * @dataProvider numbers
     */
    public function testNumber(int $number): void
    {
        $this->assertSame(1, $number);
    }

    /**
     * @return list<array{int}>
     * @psalm-pure
     */
    abstract public function numbers(): array;
}

final class MyTestCase extends NumberTestCase
{
    use ProvidesNames;

    /** @psalm-pure */
    #[\Override]
    public function numbers(): array
    {
        return [[1]];
    }
}
