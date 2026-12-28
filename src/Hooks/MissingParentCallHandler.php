<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Hooks;

use PhpParser\Node\Name;
use Psalm\Codebase;
use Psalm\PhpUnitPlugin\Fix\ParentCallFix;
use Psalm\PhpUnitPlugin\Issue\FixableIssue;
use Psalm\PhpUnitPlugin\Issue\MissingParentCall;
use Psalm\PhpUnitPlugin\Issue\Suppressions;
use Psalm\PhpUnitPlugin\PhpUnit\FixtureMethods;
use Psalm\Plugin\EventHandler\AfterClassLikeAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeAnalysisEvent;
use Psalm\Storage\ClassLikeStorage;

/**
 * Reports setUp(), tearDown(), setUpBeforeClass(), tearDownAfterClass(), assertPreConditions() and
 * assertPostConditions() overrides that don't call the parent: the parent class may be a project base test case
 * that sets up shared fixtures.
 */
final class MissingParentCallHandler implements AfterClassLikeAnalysisInterface
{
    private const TEST_CASE = 'phpunit\\framework\\testcase';

    #[\Override]
    public static function afterStatementAnalysis(AfterClassLikeAnalysisEvent $event)
    {
        $storage = $event->getClasslikeStorage();
        $codebase = $event->getCodebase();

        if (
            $storage->parent_class === null
            || !$codebase->classExtends($storage->name, 'PHPUnit\\Framework\\TestCase')
        ) {
            return null;
        }

        $parentStorage = $codebase->classlike_storage_provider->get($storage->parent_class);
        $source = $event->getStatementsSource();

        foreach (FixtureMethods::NAMES as $methodNameLc => $methodName) {
            $declaringId = $storage->declaring_method_ids[$methodNameLc] ?? null;
            $appearingId = $storage->appearing_method_ids[$methodNameLc] ?? null;
            $parentId = $parentStorage->declaring_method_ids[$methodNameLc] ?? null;

            // Inherited hooks appear in an ancestor, which gets checked on its own
            if (
                $declaringId === null
                || $parentId === null
                || $appearingId === null
                || \strtolower($appearingId->fq_class_name) !== \strtolower($storage->name)
                || \strtolower($parentId->fq_class_name) === self::TEST_CASE
                || $codebase->methods->getStorage($parentId)->abstract
            ) {
                continue;
            }

            $methodStorage = $codebase->methods->getStorage($declaringId);
            if ($methodStorage->location === null) {
                continue;
            }

            // A trait's parent:: call resolves against the using class, so it is checked per using class.
            // An aliased trait method (use T { init as setUp; }) is declared under its original name.
            $declaringStorage = $codebase->classlike_storage_provider->get($declaringId->fq_class_name);
            $classNode = $declaringStorage->is_trait
                ? $codebase->classlikes->getTraitNode($declaringStorage->name)
                : $event->getStmt();

            $method = $classNode->getMethod($declaringId->method_name);
            if (
                $method === null
                || $method->stmts === null
                || FixtureMethods::callsParent(
                    $method->stmts,
                    $methodNameLc,
                    static fn(Name $class): bool => self::resolvesToParentMethod(
                        $class,
                        $methodNameLc,
                        \strtolower((string) $parentId),
                        $codebase,
                    ),
                )
                || self::mayCallParentInHelper($methodNameLc, $storage, $codebase)
            ) {
                continue;
            }

            $issue = new MissingParentCall(
                \sprintf('Missing call to parent::%s()', $methodName),
                $methodStorage->location,
            );
            $suppressedIssues = Suppressions::of(
                $methodStorage->location,
                $methodStorage->suppressed_issues + $declaringStorage->suppressed_issues,
                $storage,
                $source,
            );
            $fix = $declaringStorage->is_trait
                ? null
                : ParentCallFix::of($codebase->getFileContents($source->getFilePath()), $method);
            FixableIssue::report($event, $issue, $fix === null ? [] : [$fix], $suppressedIssues);
        }

        return null;
    }

    /**
     * Whether a method named in the hook, or in a method named there, contains a static call of the hook. Any word
     * counts as a name, so callables do too: a missed issue is better than a call of the parent that runs twice.
     */
    private static function mayCallParentInHelper(
        string $hookNameLc,
        ClassLikeStorage $storage,
        Codebase $codebase,
    ): bool {
        $unread = $storage->declaring_method_ids;
        $names = [$hookNameLc];
        while (($name = \array_pop($names)) !== null) {
            $id = $unread[$name] ?? null;
            unset($unread[$name]);
            $method = $id === null ? null : $codebase->methods->getStorage($id);
            $hook ??= $method;
            $location = $method?->stmt_location;
            if ($location === null) {
                continue;
            }

            $length = $location->raw_file_end - $location->raw_file_start;
            $code = \substr($codebase->getFileContents($location->file_path), $location->raw_file_start, $length);
            if ($method !== $hook && \preg_match('~::\s*' . $hookNameLc . '\b~i', $code) === 1) {
                return true;
            }

            \preg_match_all('~[\w\x80-\xff]+~', \strtolower($code), $words);
            \array_push($names, ...$words[0]);
        }

        return false;
    }

    /**
     * An ancestor's name (A::setUp() in C extends B extends A) is the parent's implementation too
     * when it resolves to the same declaration.
     */
    private static function resolvesToParentMethod(
        Name $name,
        string $methodNameLc,
        string $parentMethodIdLc,
        Codebase $codebase,
    ): bool {
        $lowerName = $name->toLowerString();
        if ($lowerName === 'parent') {
            return true;
        }

        // self::setUp() and static::setUp() recurse into the override itself
        if ($lowerName === 'self' || $lowerName === 'static') {
            return false;
        }

        $class = \ltrim((string) $name->getAttribute('resolvedName', ''), '\\');
        if ($class === '') {
            return false;
        }

        // Psalm reports the unknown class itself, no need to add a second issue on top
        if (!$codebase->classOrInterfaceExists($class)) {
            return true;
        }

        $declaringId = $codebase->getDeclaringMethodId($class . '::' . $methodNameLc);

        return $declaringId !== null && \strtolower($declaringId) === $parentMethodIdLc;
    }
}
