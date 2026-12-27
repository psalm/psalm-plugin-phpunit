<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\MagicConst;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Psalm\Aliases;
use Psalm\Codebase;
use Psalm\FileManipulation;
use Psalm\Internal\Analyzer\ClassLikeAnalyzer;
use Psalm\Internal\Analyzer\ProjectAnalyzer;
use Psalm\Internal\MethodIdentifier;
use Psalm\PhpUnitPlugin\Hooks\TestCaseHandler;
use Psalm\Storage\ClassLikeStorage;
use Psalm\Storage\MethodStorage;
use Psalm\Type;

/**
 * Makes a data provider `public static`.
 *
 * @internal
 */
final class DataProviderFix
{
    /** @return FileManipulation|null null when the new modifiers may break the code or change what it does */
    public static function of(MethodIdentifier $id, MethodStorage $provider, Codebase $codebase): ?FileManipulation
    {
        $class = $codebase->classlike_storage_provider->get($id->fq_class_name);
        $location = $provider->stmt_location;
        $final = $class->final && !$class->final_from_docblock;
        if (
            $location === null
            || \str_starts_with($id->method_name, '__')
            || !$codebase->analyzer->canReportIssues($location->file_path)
            // The classes that inherit or use the provider are only known when the whole project is analysed
            || (!$final && !ProjectAnalyzer::getInstance()->full_run)
        ) {
            return null;
        }

        $method = (new NodeFinder())->findFirst(
            $codebase->getStatementsForFile($location->file_path),
            static fn(Node $node): bool => $node instanceof ClassMethod
                && $node->getStartFilePos() === $location->raw_file_start,
        );

        return $method instanceof ClassMethod
            && $class->aliases !== null
            && !TestCaseHandler::isTestOrHook($method, $class->aliases)
            && ($provider->is_static || !self::needsInstance($method, $class, $final, $codebase))
            && !self::conflicts($id, $provider, $codebase)
                ? self::modifiers($codebase->getFileContents($location->file_path), $method, !$provider->is_static)
                : null;
    }

    /** Whether another declaration of the method, a trait adaptation or a magic call depends on the modifiers. */
    private static function conflicts(MethodIdentifier $id, MethodStorage $provider, Codebase $codebase): bool
    {
        $name = $id->method_name;
        $is_other = static fn(?MethodIdentifier $other): bool => (string) $other !== (string) $id;
        $classes = $codebase->classlike_storage_provider->getAll();
        foreach ($classes as $class) {
            $resolved = $class->declaring_method_ids[$name] ?? null;
            // A redeclared private method is not in overridden_method_ids
            $inherits = \array_filter(
                \array_keys($class->parent_classes),
                static fn(string $parent): bool => !$is_other($classes[$parent]->declaring_method_ids[$name] ?? null),
            ) !== [];
            $is_magic = $provider->visibility !== ClassLikeAnalyzer::VISIBILITY_PUBLIC
                && \array_intersect_key($class->declaring_method_ids, ['__call' => 0, '__callstatic' => 0]) !== [];
            $uses_trait = isset($class->used_traits[\strtolower($id->fq_class_name)]);
            $conflicts = $is_other($resolved)
                ? $inherits && ($is_magic || $resolved !== null)
                : $is_magic
                    || isset($class->trait_visibility_map[$name])
                    || \array_filter($class->overridden_method_ids[$name] ?? [], $is_other) !== [];
            if ($conflicts || ($uses_trait && \in_array($name, $class->trait_alias_map, true))) {
                return true;
            }
        }

        return false;
    }

    private static function needsInstance(
        ClassMethod $method,
        ClassLikeStorage $class,
        bool $final,
        Codebase $codebase,
    ): bool {
        $exists = $codebase->classOrInterfaceOrEnumExists(...);
        $is_static = static function (string $fqcn, string $name) use ($codebase, $exists): ?bool {
            $id = $exists($fqcn) ? $codebase->getDeclaringMethodId("$fqcn::$name") : null;

            return $id === null ? null : $codebase->methods->getStorage(MethodIdentifier::wrap($id))->is_static;
        };
        $special = ['self' => $class->name, 'static' => $class->name, 'parent' => (string) $class->parent_class];
        $resolve = static fn(Name $name): string => $special[$name->toLowerString()]
            ?? Type::getFQCLNFromString($name->toCodeString(), $class->aliases ?? new Aliases());
        $callable_class = static fn(Expr $expr): string => match (true) {
            $expr instanceof MagicConst\Class_ => $class->name,
            $expr instanceof String_ => $special[\strtolower($expr->value)] ?? \ltrim($expr->value, '\\'),
            $expr instanceof Expr\ClassConstFetch && $expr->class instanceof Name && self::isClassName($expr)
                => $resolve($expr->class),
            default => '',
        };

        return NodeSearch::contains($method->stmts ?? [], static fn(Node $node): bool => match (true) {
            $node instanceof Expr\Variable => $node->name === 'this' || $node->name instanceof Expr,
            $node instanceof Expr\Eval_, $node instanceof Expr\Include_ => true,
            // `self` in a trait is the class using it, `static` changes when an instance of a child calls the provider
            $node instanceof Name => $node->isSpecialClassName()
                && ($class->is_trait || (!$final && $node->toLowerString() === 'static')),
            $node instanceof Expr\FuncCall => $node->name instanceof Name
                && \strtolower($node->name->getLast()) === 'compact'
                && \array_filter($node->args, static fn(Node $arg): bool => !$arg instanceof Node\Arg
                    || !$arg->value instanceof String_
                    || $arg->value->value === 'this') !== [],
            $node instanceof Expr\StaticCall => !$node->class instanceof Name
                || !$node->name instanceof Identifier
                || $is_static($resolve($node->class), $node->name->name) !== true,
            // Callables such as [self::class, 'method'] and 'parent::method' are bound to $this
            $node instanceof Expr\Array_ => \count($node->items) === 2
                && $exists($fqcn = $callable_class($node->items[0]->value))
                && ($node->items[1]->value instanceof String_
                    ? $is_static($fqcn, $node->items[1]->value->value) === false
                    : !self::isData($node->items[1]->value)),
            $node instanceof MagicConst\Class_ => $class->is_trait,
            $node instanceof String_ => \preg_match('~^(.*)::(\w+)$~', $node->value, $callable) === 1
                && (isset($special[\strtolower($callable[1])])
                    || $is_static($class->name, $callable[2]) === false),
            default => false,
        }, inClosures: true);
    }

    private static function isClassName(Expr\ClassConstFetch $fetch): bool
    {
        return $fetch->name instanceof Identifier && $fetch->name->toLowerString() === 'class';
    }

    /** Whether the expression is never the name of a method. */
    private static function isData(Expr $expr): bool
    {
        return $expr instanceof Expr\Array_
            || $expr instanceof Expr\New_
            || ($expr instanceof Node\Scalar && !$expr instanceof Node\Scalar\InterpolatedString)
            || ($expr instanceof Expr\ClassConstFetch && self::isClassName($expr))
            || ($expr instanceof Expr\ConstFetch && \in_array($expr->name->toLowerString(), ['null', 'true', 'false'], true));
    }

    private static function modifiers(string $code, ClassMethod $method, bool $add_static): ?FileManipulation
    {
        $groups = $method->attrGroups;
        $start = $groups === [] ? $method->getStartFilePos() : $groups[\count($groups) - 1]->getEndFilePos() + 1;
        $header = '<?php ' . \substr($code, $start, $method->name->getStartFilePos() - $start);
        foreach (\PhpToken::tokenize($header) as $token) {
            $position = $start + $token->pos - \strlen('<?php ');
            if ($token->is([\T_PUBLIC, \T_PROTECTED, \T_PRIVATE])) {
                $end = $position + \strlen($token->text);

                return new FileManipulation($position, $end, $add_static ? 'public static' : 'public');
            }

            // Without a visibility keyword the method is public, so it lacks `static`
            if ($token->is(\T_FUNCTION)) {
                return new FileManipulation($position, $position, 'static ');
            }
        }

        return null;
    }
}
