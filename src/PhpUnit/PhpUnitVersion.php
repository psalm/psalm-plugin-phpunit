<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\PhpUnit;

use PHPUnit\Runner\Version;

/** What differs between the supported versions of PHPUnit. */
final class PhpUnitVersion
{
    private static ?bool $reportsTooManyDatasetValues = null;
    private static ?bool $stopsCollectingDependencyValuesEarly = null;

    /** Since 12.2, PHPUnit warns about a dataset with more values than the test has parameters. */
    public static function reportsTooManyDatasetValues(): bool
    {
        return self::$reportsTooManyDatasetValues ??= \class_exists(Version::class)
            && \version_compare(Version::id(), '12.2.0', '>=');
    }

    /**
     * Collecting dependency values stops at the first dependency that is void or larger than the test, up to PHPUnit
     * 12.5.39 and 13.4.2. An unknown version (PHPUnit absent, or a phar that doesn't expose it) counts as an old one,
     * which reports less.
     */
    public static function stopsCollectingDependencyValuesEarly(): bool
    {
        if (self::$stopsCollectingDependencyValuesEarly !== null) {
            return self::$stopsCollectingDependencyValuesEarly;
        }

        if (!\class_exists(Version::class)) {
            return self::$stopsCollectingDependencyValuesEarly = true;
        }

        return self::$stopsCollectingDependencyValuesEarly = match (Version::majorVersionNumber()) {
            12 => \version_compare(Version::id(), '12.5.40', '<'),
            13 => \version_compare(Version::id(), '13.4.3', '<'),
            default => false,
        };
    }
}
