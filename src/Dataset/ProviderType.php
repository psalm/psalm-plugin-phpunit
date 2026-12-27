<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Dataset;

use Psalm\Codebase;
use Psalm\Internal\MethodIdentifier;
use Psalm\Internal\Type\TypeExpander;
use Psalm\Type;

/**
 * Reads the return type of a data provider.
 *
 * @internal
 */
final class ProviderType
{
    /**
     * `self` is the class the method appears in (the class importing a trait's method), `static` the analysed one.
     */
    public static function expand(
        Codebase $codebase,
        Type\Union $type,
        string $apparent_method_name,
        string $static_class,
    ): Type\Union {
        $appearing_id = $codebase->getAppearingMethodId($apparent_method_name);
        $self_class = $appearing_id === null ? $static_class : MethodIdentifier::wrap($appearing_id)->fq_class_name;

        return TypeExpander::expandUnion(
            $codebase,
            $type,
            $self_class,
            $static_class,
            $codebase->classlike_storage_provider->get($self_class)->parent_class,
        );
    }

    public static function unionizeIterables(Codebase $codebase, Type\Union $iterables): Type\Atomic\TIterable
    {
        /** @var Type\Union[] $key_types */
        $key_types = [];

        /** @var Type\Union[] $value_types */
        $value_types = [];

        foreach ($iterables->getAtomicTypes() as $type) {
            if (!$type->isIterable($codebase)) {
                throw new \RuntimeException('should be iterable');
            }

            if ($type instanceof Type\Atomic\TArray) {
                $key_types[] = $type->type_params[0] ?? Type::getMixed();
                $value_types[] = $type->type_params[1] ?? Type::getMixed();
            } elseif ($type instanceof Type\Atomic\TKeyedArray) {
                $key_types[] = $type->getGenericKeyType();
                $value_types[] = $type->getGenericValueType();
            } elseif ($type instanceof Type\Atomic\TNamedObject || $type instanceof Type\Atomic\TIterable) {
                [$key_types[], $value_types[]] = $codebase->getKeyValueParamsForTraversableObject($type);
            } else {
                throw new \RuntimeException('unexpected type');
            }
        }

        /** @psalm-external-mutation-free */
        $combine = static function (?Type\Union $a, Type\Union $b) use ($codebase): Type\Union {
            return $a ? Type::combineUnionTypes($a, $b, $codebase) : $b;
        };

        return new Type\Atomic\TIterable([
            array_reduce($key_types, $combine),
            array_reduce($value_types, $combine),
        ]);
    }
}
