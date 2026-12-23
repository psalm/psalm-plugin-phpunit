<?php

// A test case overrides the hooks of TestCase

namespace CliOnly\TestCaseOverridesHooksTestCase;

use PHPUnit\Framework\TestCase;

final class ImportCommandTest extends TestCase
{
    #[\Override]
    public static function setUpBeforeClass(): void {}

    #[\Override]
    protected function setUp(): void {}

    #[\Override]
    protected function tearDown(): void {}

    public function testItImports(): void
    {
        $this->assertTrue(true);
    }
}
