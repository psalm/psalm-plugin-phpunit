<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Hooks;

use PhpParser\Node\Name;
use Psalm\Codebase;
use Psalm\IssueBuffer;
use Psalm\PhpUnitPlugin\FixtureMethods;
use Psalm\PhpUnitPlugin\Issue\MissingParentCall;
use Psalm\PhpUnitPlugin\Suppressions;
use Psalm\Plugin\EventHandler\AfterClassLikeAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeAnalysisEvent;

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
            $code = $codebase->getFileContents($source->getFilePath());
            $parentMethod = $codebase->methods->getStorage($parentId);
            // The parent of a trait method differs by class
            $fix = $declaringStorage->is_trait
                ? null
                : ParentCallFixHandler::fix($code, $classNode, $method, $methodStorage, $parentMethod);
            if ($fix !== null && $codebase->shouldFixIssue($issue, $suppressedIssues)) {
                $event->setFileReplacements([...$event->getFileReplacements(), $fix]);
            } else {
                IssueBuffer::accepts($issue, $suppressedIssues, $fix !== null);
            }
        }

        return null;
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
