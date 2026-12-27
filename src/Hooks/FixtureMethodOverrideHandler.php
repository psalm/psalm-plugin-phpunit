<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Hooks;

use PhpParser\Node\Name;
use Psalm\PhpUnitPlugin\PhpUnit\FixtureMethods;
use Psalm\Plugin\EventHandler\AfterClassLikeVisitInterface;
use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeVisitEvent;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;

/**
 * Doesn't require #[\Override] on the setUp()-style methods of a test case that call parent::, as the call already
 * shows the override. Registered for ensureOverrideAttributeOnFixtureMethods="false".
 */
final class FixtureMethodOverrideHandler implements AfterClassLikeVisitInterface, AfterCodebasePopulatedInterface
{
    private const CALLS_PARENT = self::class;

    /**
     * The keys of suppressed_issues are source offsets, and Psalm merges the ones of the code around an anonymous
     * class over its own: an appended suppression (0, 1...) could be lost there.
     */
    private const SUPPRESSION_KEY = -1;

    #[\Override]
    public static function afterClassLikeVisit(AfterClassLikeVisitEvent $event)
    {
        $storage = $event->getStorage();

        foreach ($event->getStmt()->getMethods() as $method) {
            $methodNameLc = $method->name->toLowerString();
            if (
                isset(FixtureMethods::NAMES[$methodNameLc], $storage->methods[$methodNameLc])
                && FixtureMethods::callsParent(
                    $method->stmts ?? [],
                    $methodNameLc,
                    static fn(Name $class): bool => $class->toLowerString() === 'parent',
                )
            ) {
                $storage->methods[$methodNameLc]->custom_metadata[self::CALLS_PARENT] = true;
            }
        }
    }

    /** The ancestors of a class are only known now. */
    #[\Override]
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event)
    {
        $codebase = $event->getCodebase();

        foreach ($codebase->classlike_storage_provider->getAll() as $name => $storage) {
            foreach (\array_intersect_key($storage->methods, FixtureMethods::NAMES) as $method) {
                if (
                    isset($method->custom_metadata[self::CALLS_PARENT])
                    && $codebase->classExtends($name, 'PHPUnit\Framework\TestCase')
                ) {
                    $method->suppressed_issues[self::SUPPRESSION_KEY] = 'MissingOverrideAttribute';
                }
            }
        }
    }
}
