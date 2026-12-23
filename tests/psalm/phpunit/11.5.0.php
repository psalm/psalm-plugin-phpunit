<?php

declare(strict_types=1);

namespace PHPUnit\Runner;

/** The version the plugin sees, whatever PHPUnit is installed. */
final class Version
{
    public static function id(): string
    {
        return '11.5.0';
    }

    public static function majorVersionNumber(): int
    {
        return 11;
    }
}
