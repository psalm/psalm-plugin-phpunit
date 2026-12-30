<?php

declare(strict_types=1);

namespace PHPUnit\Runner;

/** The version the plugin sees, whatever PHPUnit is installed. PHPUnit 9 has no majorVersionNumber(). */
final class Version
{
    public static function id(): string
    {
        return '9.6.39';
    }
}
