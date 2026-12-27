<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\PhpUnit;

use Psalm\Codebase;
use Psalm\Internal\Analyzer\ClassLikeAnalyzer;
use Psalm\Storage\ClassLikeStorage;
use Psalm\Storage\MethodStorage;

/**
 * Which methods PHPUnit runs as tests: the public ones named test* (in this case) or marked with #[Test].
 *
 * @internal
 */
final class TestMethod
{
    /**
     * @param lowercase-string $name_lc the name the class knows the method by
     * @param bool $marked whether the method has #[Test]
     */
    public static function isTest(
        Codebase $codebase,
        ClassLikeStorage $class,
        MethodStorage $method,
        string $name_lc,
        bool $marked,
    ): bool {
        // The class using a trait names and exposes its methods, also for a subclass
        $appearing_id = $class->appearing_method_ids[$name_lc] ?? null;
        $appearing_class = $appearing_id === null
            ? $class
            : $codebase->classlike_storage_provider->get($appearing_id->fq_class_name);

        return ($marked || \str_starts_with(self::casedName($appearing_class, $method, $name_lc), 'test'))
            && self::visibility($codebase, $class, $appearing_class, $method, $name_lc)
                === ClassLikeAnalyzer::VISIBILITY_PUBLIC;
    }

    /**
     * A trait method has the visibility the class imports it with. A method the class declares itself keeps its own.
     *
     * @param lowercase-string $name_lc
     */
    private static function visibility(
        Codebase $codebase,
        ClassLikeStorage $class,
        ClassLikeStorage $appearing_class,
        MethodStorage $method,
        string $name_lc,
    ): int {
        $declaring_id = $class->declaring_method_ids[$name_lc] ?? null;

        return $declaring_id !== null
            && $codebase->classlike_storage_provider->get($declaring_id->fq_class_name)->is_trait
                ? $appearing_class->trait_visibility_map[$name_lc] ?? $method->visibility
                : $method->visibility;
    }

    /**
     * @param lowercase-string $name_lc
     *
     * @psalm-mutation-free
     */
    private static function casedName(ClassLikeStorage $class, MethodStorage $method, string $name_lc): string
    {
        foreach ($class->trait_alias_map_cased as $alias => $_) {
            if (\strtolower($alias) === $name_lc) {
                return $alias;
            }
        }

        return $method->cased_name ?? $name_lc;
    }
}
