<?php

// A test case inherits an interface from an abstract test case outside the test suites

namespace CliOnly\TestCaseInheritsInterfaceAbstractTestCaseOutsideTest;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface ConfigProvider
{
    /** @psalm-impure */
    public function provideConfigFilePath(): string;
}

abstract class RuleTestCase extends TestCase implements ConfigProvider {}

abstract class RedeclaringTestCase extends TestCase implements ConfigProvider
{
    #[\Override]
    abstract public function provideConfigFilePath(): string;
}

final class RuleTest extends RuleTestCase
{
    #[\Override]
    public function provideConfigFilePath(): string
    {
        return 'rule.php';
    }
}

final class RedeclaringTest extends RedeclaringTestCase
{
    #[\Override]
    public function provideConfigFilePath(): string
    {
        return 'rule.php';
    }
}
