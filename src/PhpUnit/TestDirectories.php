<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\PhpUnit;

use Psalm\PhpUnitPlugin\Hooks\TestCaseHandler;

/**
 * @internal
 */
final class TestDirectories
{
    /**
     * The directories of the test suites, and those of `autoload-dev` around them (`tests/` around `tests/Unit`), that
     * `autoload` loads nothing from: no process that serves users runs their code. Nothing is known without `autoload`.
     *
     * @return list<string>
     */
    public static function ofTestCodeOnly(string $base_dir): array
    {
        $autoload = self::autoloadPaths($base_dir);
        $production_paths = \array_keys($autoload, true, true);
        $suites = TestCaseHandler::getTestSuitePaths($base_dir);

        $directories = [];
        foreach ([...$suites, ...\array_keys($autoload, false, true)] as $path) {
            $holds_one_of = static fn(string $other): bool => TestCaseHandler::isInPaths($other, [$path]);
            if ($production_paths !== []
                && \is_dir($path)
                && \array_filter($suites, $holds_one_of) !== []
                && \array_filter($production_paths, $holds_one_of) === []
                && !TestCaseHandler::isInPaths($path, $production_paths)
            ) {
                $directories[] = $path;
            }
        }

        return $directories;
    }

    /** @return array<string, bool> the real paths that composer.json loads => whether production code does too */
    private static function autoloadPaths(string $base_dir): array
    {
        $composer = (array) \json_decode((string) @\file_get_contents("$base_dir/composer.json"), true);
        $paths = [];
        foreach (['autoload-dev', 'autoload'] as $section) {
            $kinds = \array_intersect_key(
                (array) ($composer[$section] ?? []),
                ['psr-4' => 0, 'psr-0' => 0, 'classmap' => 0, 'files' => 0],
            );
            \array_walk_recursive($kinds, static function (mixed $path) use (&$paths, $base_dir, $section): void {
                $real_path = \is_string($path) ? \realpath("$base_dir/$path") : false;
                if ($real_path !== false) {
                    $paths[$real_path] = $section === 'autoload';
                }
            });
        }

        return $paths;
    }
}
