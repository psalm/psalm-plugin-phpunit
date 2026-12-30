<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\PhpUnit;

use PHPUnit\Runner\Version;

/** What differs between the versions of PHPUnit. */
final class PhpUnitVersion
{
    private static ?bool $isOlderThan12 = null;
    private static ?bool $reportsTooManyDatasetValues = null;
    private static ?bool $stopsCollectingDependencyValuesEarly = null;

    /**
     * Composer keeps the plugin away from PHPUnit 11 and older, but not if Psalm has its own directory or is a phar.
     * The plugin then leaves out what only holds for PHPUnit 12. An unknown version is not an old one.
     */
    public static function isOlderThan12(): bool
    {
        return self::$isOlderThan12 ??= \class_exists(Version::class)
            && \version_compare(Version::id(), '12', '<');
    }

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

        // PHPUnit 9 has no Version::majorVersionNumber()
        $version = Version::id();

        return self::$stopsCollectingDependencyValuesEarly = \version_compare($version, '12.5.40', '<')
            || (\version_compare($version, '13', '>=') && \version_compare($version, '13.4.3', '<'));
    }
}
