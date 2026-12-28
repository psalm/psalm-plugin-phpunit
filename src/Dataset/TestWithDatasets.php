<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Dataset;

use PhpParser\BuilderFactory;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\TestWithJson;
use Psalm\Aliases;
use Psalm\Codebase;
use Psalm\Internal\Analyzer\ClosureAnalyzer;
use Psalm\Internal\Analyzer\Statements\Expression\SimpleTypeInferer;
use Psalm\Internal\Provider\NodeDataProvider;
use Psalm\Storage\FunctionLikeParameter;
use Psalm\Storage\MethodStorage;
use Psalm\Type;
use Psalm\Type\Atomic\TArray;
use Psalm\Type\Atomic\TClassString;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TLiteralClassString;
use Psalm\Type\Atomic\TMixed;
use Psalm\Type\Union;

/**
 * What the #[TestWith] and #[TestWithJson] attributes of a test say about its parameters. Unlike a provider's
 * return type, their values are examples, so the types they give are generalised.
 *
 * @internal
 */
final class TestWithDatasets
{
    private const ARGUMENTS = [TestWith::class => 'data', TestWithJson::class => 'json'];

    /** @psalm-mutation-free */
    public static function isUsedBy(MethodStorage $method): bool
    {
        return \array_intersect_key(self::ARGUMENTS, \array_column($method->attributes, null, 'fq_class_name')) !== [];
    }

    /**
     * The shape of the dataset of each attribute, without literal values. Null when one of them is not one readable
     * array, as its dataset runs too.
     *
     * @return list<TArray|TKeyedArray>|null
     */
    public static function shapes(Codebase $codebase, MethodStorage $method): ?array
    {
        $shapes = [];
        foreach ($method->attributes as $attribute) {
            $name = self::ARGUMENTS[$attribute->fq_class_name] ?? null;
            if ($name === null) {
                continue;
            }

            $type = null;
            foreach ($attribute->args as $position => $arg) {
                if ($arg->name === $name || ($arg->name === null && $position === 0)) {
                    $type = $codebase->getAttributeArgType($arg);
                }
            }
            if ($name === 'json') {
                $json = $type?->isSingleStringLiteral() ? $type->getSingleStringLiteral()->value : null;
                $type = $json === null ? null : self::jsonType($codebase, $json);
            }

            $shape = $type?->isSingleAtomic() ? ClosureAnalyzer::widenLiterals($type)->getSingleAtomic() : null;
            if (!$shape instanceof TArray && !$shape instanceof TKeyedArray) {
                return null;
            }
            $shapes[] = $shape;
        }

        return $shapes;
    }

    /** The type of the data of a #[TestWithJson], or null when it is not an array. */
    public static function jsonType(Codebase $codebase, string $json, Aliases $aliases = new Aliases()): ?Union
    {
        /** @var array|scalar|null $values */
        $values = \json_decode($json, true);

        return \is_array($values)
            ? SimpleTypeInferer::infer($codebase, new NodeDataProvider(), (new BuilderFactory())->val($values), $aliases)
            : null;
    }

    /**
     * The type to give a parameter that the datasets pass $passed to, or null to leave it alone.
     */
    public static function parameterType(
        Codebase $codebase,
        FunctionLikeParameter $param,
        Union $declared,
        Union $passed,
    ): ?Union {
        // a docblock describes what the data may lack, such as optional keys
        if ($param->has_docblock_type || $passed->isNull()) {
            return null;
        }

        $type = self::generalize($passed);

        // A declared type that no dataset passes stays, so that the test may still check for it
        $missing = [];
        foreach ($declared->getAtomicTypes() as $declared_atomic) {
            $member = new Union([$declared_atomic]);
            foreach ($type->getAtomicTypes() as $atomic) {
                if ($codebase->isTypeContainedByType(new Union([$atomic]), $member, false, false, false, false)) {
                    continue 2;
                }
            }
            $missing[] = $declared_atomic;
        }

        return $missing === [] ? $type : Type::combineUnionTypes($type, new Union($missing), $codebase);
    }

    /**
     * A list or int-keyed map with one type of values is an example of one of any size. Tuples of several types and
     * string keys stay a shape.
     *
     * @psalm-pure
     */
    private static function generalize(Union $type): Union
    {
        $atomics = [];
        foreach ($type->getAtomicTypes() as $atomic) {
            if ($atomic instanceof TKeyedArray) {
                $properties = \array_map(self::generalize(...), $atomic->properties);
                $ids = \array_map(static fn(Union $property): string => $property->getId(), $properties);
                $value = \reset($properties)->setPossiblyUndefined(false);
                $atomic = match (true) {
                    \count(\array_unique($ids)) > 1 || !$atomic->getGenericKeyType()->isInt()
                        => $atomic->setProperties($properties),
                    $atomic->is_list => Type::getListAtomic($value),
                    default => new TArray([Type::getInt(), $value]),
                };
            } elseif ($atomic instanceof TArray && $atomic->isEmptyArray()) {
                $atomic = Type::getArrayAtomic();
            } elseif ($atomic instanceof TLiteralClassString) {
                $atomic = new TClassString();
            }
            $atomics[] = $atomic;
        }

        // inside an array, a value that is only ever null says as little as no value
        return $type->setTypes($type->isNull() ? [new TMixed()] : $atomics);
    }
}
