<?php

// Test cases that can be cloned or unserialized need no check of the command line

namespace CliOnly\TestCasesCanClonedUnserializedNeedNoCheckCommandLine;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface ConfigProvider
{
    /** @psalm-impure */
    public function provideConfigFilePath(): string;
}

abstract class RuleTestCase extends TestCase implements ConfigProvider
{
    public function __clone() {}

    #[\Override]
    public function provideConfigFilePath(): string
    {
        return 'rule.php';
    }
}
