<?php

namespace CliOnly\WithDev\Tests;

final class FooTest extends \PHPUnit\Framework\TestCase implements Contract
{
    #[\Override]
    public static function boot(): string
    {
        return __DIR__;
    }
}
