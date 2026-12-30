<?php

// Only setUp() and @before initialize properties

namespace Initializers\PropertyWithoutInitializerIsReported;

use PHPUnit\Framework\TestCase;

final class InitializedTest extends TestCase
{
    private int $number;

    #[\Override]
    protected function setUp(): void
    {
        $this->number = 1;
    }

    public function testNumber(): void
    {
        $this->assertSame(1, $this->number);
    }
}

final class UninitializedTest extends TestCase
{
    private int $number; // error: PropertyNotSetInConstructor "Property Initializers\PropertyWithoutInitializerIsReported\UninitializedTest::$number is not defined"

    /**
     * @beforeClass
     */
    public static function prepare(): void {}

    public function testNumber(): void
    {
        $this->assertSame(1, $this->number);
    }
}
