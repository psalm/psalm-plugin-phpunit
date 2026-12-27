<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Hooks;

use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\UsesFunction;
use PHPUnit\Framework\Attributes\UsesMethod;
use Psalm\Codebase;
use Psalm\CodeLocation;
use Psalm\Issue;
use Psalm\IssueBuffer;
use Psalm\PhpUnitPlugin\PhpUnit\PhpUnitAttribute;
use Psalm\Plugin\EventHandler\AfterClassLikeAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeAnalysisEvent;
use Psalm\StatementsSource;
use Psalm\Storage\ClassLikeStorage;

/**
 * Reports #[CoversMethod], #[CoversFunction], #[UsesMethod] and #[UsesFunction] targets that do not exist. Psalm
 * already reports missing classes in attribute arguments.
 */
final class CoversTargetHandler implements AfterClassLikeAnalysisInterface
{
    /** @var array<string, string> */
    private const METHOD_ATTRIBUTES = [
        CoversMethod::class => 'CoversMethod',
        UsesMethod::class => 'UsesMethod',
    ];

    /** @var array<string, string> */
    private const FUNCTION_ATTRIBUTES = [
        CoversFunction::class => 'CoversFunction',
        UsesFunction::class => 'UsesFunction',
    ];

    #[\Override]
    public static function afterStatementAnalysis(AfterClassLikeAnalysisEvent $event)
    {
        $codebase = $event->getCodebase();
        $storage = $event->getClasslikeStorage();

        if (!$codebase->classExtends($storage->name, 'PHPUnit\Framework\TestCase')) {
            return null;
        }

        self::checkTargets($codebase, $event->getStatementsSource(), $event->getStmt(), $storage);

        return null;
    }

    private static function checkTargets(
        Codebase $codebase,
        StatementsSource $source,
        ClassLike $stmt,
        ClassLikeStorage $storage,
    ): void {
        $aliases = $source->getAliases();
        $suppressed = $storage->suppressed_issues + $source->getSuppressedIssues();

        foreach (PhpUnitAttribute::of($stmt, $aliases, ...\array_keys(self::METHOD_ATTRIBUTES)) as $attribute) {
            $method_name = $attribute->argument('methodName', 1);
            $class_name = $attribute->className('className', 0, $storage);
            // A missing class is reported by Psalm
            if (
                $class_name === null
                || !$method_name instanceof String_
                || !self::classLikeExists($codebase, $class_name)
            ) {
                continue;
            }

            $target = $class_name . '::' . $method_name->value;
            if ($codebase->getDeclaringMethodId($target) === null) {
                IssueBuffer::accepts(new Issue\UndefinedMethod(
                    self::attributeMessage(self::METHOD_ATTRIBUTES[$attribute->class], $target),
                    new CodeLocation($source, $method_name),
                    $target,
                ), $suppressed);
            }
        }

        foreach (PhpUnitAttribute::of($stmt, $aliases, ...\array_keys(self::FUNCTION_ATTRIBUTES)) as $attribute) {
            $function_name = $attribute->argument('functionName', 0);
            if (!$function_name instanceof String_) {
                continue;
            }

            $function_id = \ltrim($function_name->value, '\\');
            if (!$codebase->functions->isDeclaredInCode($function_id, $codebase->scanner)) {
                IssueBuffer::accepts(new Issue\UndefinedFunction(
                    self::attributeMessage(self::FUNCTION_ATTRIBUTES[$attribute->class], $function_id),
                    new CodeLocation($source, $function_name),
                    $function_id,
                ), $suppressed);
            }
        }
    }

    /** @psalm-pure */
    private static function attributeMessage(string $attribute, string $target): string
    {
        return '#[' . $attribute . '] target ' . $target . ' is not defined';
    }

    /** Unlike methodExists() and the class checks with a location, this does not mark the target as used. */
    private static function classLikeExists(Codebase $codebase, string $name): bool
    {
        return $codebase->classlikes->classOrInterfaceOrEnumExists($name) || $codebase->classlikes->traitExists($name);
    }
}
