<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Hooks;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\TestWithJson;
use Psalm\Internal\Analyzer\MethodAnalyzer;
use Psalm\Plugin\EventHandler\AfterExpressionAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterExpressionAnalysisEvent;
use Psalm\StatementsSource;
use Psalm\Storage\MethodStorage;
use Psalm\Type;
use Psalm\Type\Atomic\TClosure;
use Psalm\Type\Union;

/**
 * Psalm analyses the arguments of attributes but throws the node types away. The data of #[TestWith(...)] and
 * #[TestWithJson(...)] and the return type of a closure, as in #[DataProviderClosure(...)], are kept by the start
 * offset of the argument in its file. Unlike the unresolved types of the attribute storage, they have the types of
 * constants and enum cases.
 *
 * A method's attributes and its class are analysed by the same process, and custom_metadata only holds scalars,
 * so the types are kept per method storage here.
 */
final class DatasetTypeHandler implements AfterExpressionAnalysisInterface
{
    /** @var \WeakMap<object, array<int, Union>>|null */
    private static ?\WeakMap $dataTypes = null;

    public static function dataType(MethodStorage $storage, int $position): ?Union
    {
        if (self::$dataTypes === null || !isset(self::$dataTypes[$storage])) {
            return null;
        }

        /** @var array<int, Union> $types */
        $types = self::$dataTypes[$storage];

        return $types[$position] ?? null;
    }

    #[\Override]
    public static function afterExpressionAnalysis(AfterExpressionAnalysisEvent $event): ?bool
    {
        if (!$event->getContext()->inside_attribute) {
            return null;
        }

        $expr = $event->getExpr();
        $statements_source = $event->getStatementsSource();
        $is_closure = $expr instanceof Closure || $expr instanceof ArrowFunction;
        // The attribute is analysed as a `new` expression, after its arguments
        $data = $is_closure ? $expr : self::testWithArgument($expr, $statements_source);
        if ($data === null) {
            return null;
        }

        $method_analyzer = $statements_source->getSource();
        if (!$method_analyzer instanceof MethodAnalyzer) {
            return null;
        }

        $storage = $method_analyzer->getFunctionLikeStorage();
        if (!$storage instanceof MethodStorage) {
            return null;
        }

        $type = $statements_source->getNodeTypeProvider()->getType($data);
        if ($is_closure) {
            $closure_type = $type;
            $type = null;
            foreach ($closure_type?->getAtomicTypes() ?? [] as $atomic) {
                if ($atomic instanceof TClosure) {
                    $type = $atomic->return_type;
                }
            }
        }

        if ($type === null) {
            return null;
        }

        if (self::$dataTypes === null) {
            /** @var \WeakMap<object, array<int, Union>> $data_types */
            $data_types = new \WeakMap();
            self::$dataTypes = $data_types;
        }

        /** @var array<int, Union> $types */
        $types = self::$dataTypes[$storage] ?? [];

        $types[$data->getStartFilePos()] = $type;
        self::$dataTypes[$storage] = $types;

        return null;
    }

    /** The data of a #[TestWith] or #[TestWithJson] */
    private static function testWithArgument(Expr $expr, StatementsSource $source): ?Expr
    {
        if (!$expr instanceof New_ || !$expr->class instanceof Name) {
            return null;
        }

        $parameter = match (Type::getFQCLNFromString($expr->class->toCodeString(), $source->getAliases())) {
            TestWith::class => 'data',
            TestWithJson::class => 'json',
            default => null,
        };
        if ($parameter === null) {
            return null;
        }

        $args = [];
        foreach ($expr->args as $position => $arg) {
            if ($arg instanceof Arg) {
                $args[$arg->name?->toString() ?? $position] = $arg->value;
            }
        }

        return $args[$parameter] ?? $args[0] ?? null;
    }
}
