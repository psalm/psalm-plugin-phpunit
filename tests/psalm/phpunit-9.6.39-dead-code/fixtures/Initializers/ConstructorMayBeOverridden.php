<?php

// The constructor of a test case may be overridden

namespace Initializers\ConstructorMayBeOverridden;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase
{
    protected string $locale;

    /**
     * @param array<array-key, mixed> $data
     * @param int|string $dataName
     */
    public function __construct(?string $name = null, array $data = [], $dataName = '')
    {
        parent::__construct($name, $data, $dataName); // error: InternalMethod "The method PHPUnit\Framework\TestCase::__construct is internal to PHPUnit"
        $this->locale = 'be';
    }
}

final class MyTestCase extends BaseTestCase
{
    private int $number;
    private int $other;

    /**
     * @before
     */
    public function prepare(): void
    {
        $this->number = 1;
    }

    #[\Override]
    protected function setUp(): void
    {
        $this->other = 2;
    }

    public function testLocale(): void
    {
        $this->assertSame('be', $this->locale);
        $this->assertSame($this->other, $this->number);
    }
}

final class RequiredArgumentsTest extends TestCase
{
    private string $label;

    /**
     * @param array<array-key, mixed> $data
     */
    public function __construct(string $name, array $data, string $dataName)
    {
        parent::__construct($name, $data, $dataName); // error: InternalMethod "The method PHPUnit\Framework\TestCase::__construct is internal to PHPUnit"
        $this->label = $dataName;
    }

    public function testLabel(): void
    {
        $this->assertNotSame('a', $this->label);
    }
}
