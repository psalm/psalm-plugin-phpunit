<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Fix;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Psalm\Codebase;
use Psalm\FileManipulation;
use Psalm\Internal\MethodIdentifier;
use Psalm\Storage\ClassLikeStorage;

/**
 * Makes a data provider `public static`.
 *
 * @internal
 */
final class DataProviderFix
{
    public static function of(MethodIdentifier $id, Codebase $codebase): ?FileManipulation
    {
        $class = $codebase->classlike_storage_provider->get($id->fq_class_name);
        $provider = $codebase->methods->getStorage($id);
        $location = $provider->stmt_location;
        if (
            $location === null
            || $class->is_trait
            || $provider->overridden_downstream
            || ($class->overridden_method_ids[$id->method_name] ?? []) !== []
            // PHPUnit would run a public testData() as a test, and PHP rejects a static __invoke()
            || \preg_match('~^(test|__)~', $id->method_name) === 1
            || !$codebase->analyzer->canReportIssues($location->file_path)
        ) {
            return null;
        }

        $finder = new NodeFinder();
        $method = $finder->findFirst(
            $codebase->getStatementsForFile($location->file_path),
            static fn(Node $node): bool => $node instanceof ClassMethod
                && $node->getStartFilePos() === $location->raw_file_start,
        );
        if (
            !$method instanceof ClassMethod
            || $finder->findFirst(
                $method->stmts ?? [],
                static fn(Node $node): bool => self::needsInstance($node, $class, $codebase),
            ) !== null
        ) {
            return null;
        }

        $attributes = $method->attrGroups;
        $start = $attributes === []
            ? $method->getStartFilePos()
            : $attributes[\count($attributes) - 1]->getEndFilePos() + 1;
        // A comment among the modifiers does not match
        $modifiers = '~\G\s*(?:(?:final|static)\s+)*+(public|protected|private|(?=function\b))~i';
        $code = $codebase->getFileContents($location->file_path);
        if (\preg_match($modifiers, $code, $matches, \PREG_OFFSET_CAPTURE, $start) !== 1) {
            return null;
        }

        [$visibility, $offset] = $matches[1];
        $static = $provider->is_static ? '' : 'static';

        return new FileManipulation(
            $offset,
            $offset + \strlen($visibility),
            $visibility === '' ? $static . ' ' : \rtrim('public ' . $static),
        );
    }

    private static function needsInstance(Node $node, ClassLikeStorage $class, Codebase $codebase): bool
    {
        if ($node instanceof Expr\StaticCall && $node->class instanceof Name && $node->class->toLowerString() === 'self') {
            $id = $node->name instanceof Identifier
                ? $class->declaring_method_ids[$node->name->toLowerString()] ?? null
                : null;

            return $id === null || !$codebase->methods->getStorage($id)->is_static;
        }

        return match (true) {
            $node instanceof Expr\Variable => $node->name === 'this' || $node->name instanceof Expr,
            $node instanceof Name => \in_array($node->toLowerString(), ['static', 'parent', 'compact'], true),
            default => $node instanceof Expr\Eval_ || $node instanceof Expr\Include_,
        };
    }
}
