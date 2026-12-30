<?php

namespace CliOnly\Custom;

final class FooTest extends \PHPUnit\Framework\TestCase
{
    public static function boot(): string
    {
        return __DIR__;
    }
}
