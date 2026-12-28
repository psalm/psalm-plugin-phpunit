<?php

declare(strict_types=1);

namespace PHPUnit\Runner;

/** The version the plugin sees, whatever PHPUnit is installed. */
final class Version
{
    public static function id(): string
    {
        return '12.5.40';
    }

    public static function majorVersionNumber(): int
    {
        return 12;
    }
}
