<?php

namespace Psalm\PhpUnitPlugin\PhpUnit;

use Psalm\Codebase;
use Psalm\PhpUnitPlugin\Hooks\MockMethodHandler;
use Psalm\Type;
use Psalm\Type\Atomic;
use Psalm\Type\Atomic\TArray;
use Psalm\Type\Atomic\TBool;
use Psalm\Type\Atomic\TCallable;
use Psalm\Type\Atomic\TClosure;
use Psalm\Type\Atomic\TFalse;
use Psalm\Type\Atomic\TFloat;
use Psalm\Type\Atomic\TInt;
use Psalm\Type\Atomic\TIterable;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Atomic\TNever;
use Psalm\Type\Atomic\TNull;
use Psalm\Type\Atomic\TObject;
use Psalm\Type\Atomic\TResource;
use Psalm\Type\Atomic\TScalar;
use Psalm\Type\Atomic\TString;
use Psalm\Type\Atomic\TTemplateParam;
use Psalm\Type\Atomic\TTrue;
use Psalm\Type\Atomic\TVoid;
use Psalm\Type\Union;

/**
 * The native return type of a doubled method, as PHPUnit applies it to the values configured for the method
 * (ConfigurableMethod::mayReturn()). Anything Psalm cannot decide counts as accepted.
 */
final class MockedReturnType
{
    /** The classes of the native types compared with a value */
    private const COMPARED = [
        TNull::class,
        TBool::class,
        TTrue::class,
        TFalse::class,
        TInt::class,
        TFloat::class,
        TString::class,
        TArray::class,
        TIterable::class,
        TObject::class,
        TCallable::class,
        TNamedObject::class,
        TClosure::class,
    ];

    /**
     * @return Union|null null if the class does not declare the method, mixed if PHPUnit's check cannot be told
     */
    public static function of(Codebase $codebase, string $class, string $method): ?Union
    {
        $methodId = $codebase->getDeclaringMethodId($class . '::' . $method);
        if ($methodId === null) {
            return null;
        }

        [$declaringClass, $declaringMethod] = \explode('::', $methodId);
        $storage = $codebase->classlike_storage_provider->get($declaringClass);
        $type = ($storage->methods[\strtolower($declaringMethod)] ?? null)?->signature_return_type;

        // a stub may declare another type than the class PHPUnit reflects
        if ($type === null || !$storage->user_defined || $storage->stubbed) {
            return Type::getMixed();
        }

        // in a trait, self and static are the class using it
        if ($storage->is_trait) {
            $appearing = $codebase->getAppearingMethodId($class . '::' . $method);
            if ($appearing === null) {
                return Type::getMixed();
            }

            $storage = $codebase->classlike_storage_provider->get(\explode('::', $appearing)[0]);
        }

        $atomics = [];
        foreach ($type->getAtomicTypes() as $atomic) {
            if ($atomic instanceof TNamedObject) {
                $name = match (\strtolower($atomic->value)) {
                    'self', 'static' => $storage->name,
                    'parent' => $storage->parent_class,
                    default => $atomic->value,
                };
                if ($name === null) {
                    return Type::getMixed();
                }

                if ($name !== $atomic->value) {
                    $atomic = new TNamedObject($name);
                }
            }

            $atomics[] = $atomic;
        }

        return new Union($atomics);
    }

    public static function accepts(Codebase $codebase, Union $declared, Atomic $value): bool
    {
        if ($value instanceof TNever) {
            return true;
        }

        if ($value instanceof TTemplateParam) {
            foreach ($value->as->getAtomicTypes() as $bound) {
                if (self::accepts($codebase, $declared, $bound)) {
                    return true;
                }
            }

            return false;
        }

        $members = $declared->getAtomicTypes();

        // PHPUnit's null member of a union takes any value, so only ?T is checked, as T or null. A scalar stands for
        // several members.
        if ($declared->isNullable()) {
            $others = \array_filter($members, static fn(Atomic $member): bool => !$member instanceof TNull);
            $other = \reset($others);
            if (
                \count($others) !== 1
                || $other instanceof TScalar
                || $other instanceof TNamedObject && $other->getIntersectionTypes() !== []
            ) {
                return true;
            }
        }

        foreach ($members as $member) {
            if (self::memberAccepts($codebase, $member, $value)) {
                return true;
            }
        }

        return false;
    }

    private static function memberAccepts(Codebase $codebase, Atomic $declared, Atomic $value): bool
    {
        if ($declared instanceof TVoid || $declared instanceof TNever) {
            return false;
        }

        // what Psalm makes of int|float|string|bool
        if ($declared instanceof TScalar) {
            return !($value instanceof TNull
                || $value instanceof TArray
                || $value instanceof TKeyedArray
                || $value instanceof TNamedObject
                || $value instanceof TObject
                || $value instanceof TResource);
        }

        // mixed, and any atomic unknown here, may hold anything
        if (!\in_array($declared::class, self::COMPARED, true)) {
            return true;
        }

        return match (true) {
            $value instanceof TNull => $declared instanceof TNull,
            $value instanceof TBool => $declared instanceof TBool
                && !($declared instanceof TTrue && $value instanceof TFalse)
                && !($declared instanceof TFalse && $value instanceof TTrue),
            $value instanceof TInt => $declared instanceof TInt,
            $value instanceof TFloat => $declared instanceof TFloat,
            $value instanceof TString => $declared instanceof TString || $declared instanceof TCallable,
            $value instanceof TArray, $value instanceof TKeyedArray => $declared instanceof TArray
                || $declared instanceof TIterable
                || $declared instanceof TCallable,
            $value instanceof TResource => false,
            $value instanceof TNamedObject => match (true) {
                // only non-objects are rejected by A&B
                $declared instanceof TNamedObject => $declared->getIntersectionTypes() !== []
                    || self::mayBeInstanceOf($codebase, $value, $declared->value),
                $declared instanceof TIterable => self::mayBeInstanceOf($codebase, $value, \Traversable::class),
                default => $declared instanceof TObject || $declared instanceof TCallable,
            },
            $value instanceof TObject => $declared instanceof TNamedObject
                || $declared instanceof TObject
                || $declared instanceof TIterable
                || $declared instanceof TCallable,
            default => true,
        };
    }

    private static function mayBeInstanceOf(Codebase $codebase, TNamedObject $value, string $class): bool
    {
        $parts = [$value, ...$value->getIntersectionTypes()];
        // one part that is the class settles it, the marker of a double included
        foreach ($parts as $part) {
            if ($part instanceof TNamedObject && self::isA($codebase, $part->value, $class)) {
                return true;
            }
        }

        foreach ($parts as $part) {
            // a double is typed as Foo&MockObject, and the marker says nothing about Foo
            if (
                $part instanceof TNamedObject
                && !(\count($parts) > 1 && \in_array(\strtolower($part->value), MockMethodHandler::DOUBLE_CLASSES, true))
                && !self::mayShareInstances($codebase, $part->value, $class)
            ) {
                return false;
            }
        }

        return true;
    }

    private static function mayShareInstances(Codebase $codebase, string $first, string $second): bool
    {
        $provider = $codebase->classlike_storage_provider;
        $first = $codebase->classlikes->getUnAliasedName($first);
        $second = $codebase->classlikes->getUnAliasedName($second);
        if (!$provider->has($first) || !$provider->has($second)) {
            return true;
        }

        if (self::isA($codebase, $first, $second) || self::isA($codebase, $second, $first)) {
            return true;
        }

        $storages = [$provider->get($first), $provider->get($second)];
        foreach ($storages as $storage) {
            if ($storage->final && !$storage->final_from_docblock || $storage->is_enum) {
                return false;
            }
        }

        return $storages[0]->is_interface || $storages[1]->is_interface;
    }

    /**
     * Whether the class is the other one or a descendant of it.
     */
    private static function isA(Codebase $codebase, string $class, string $ancestor): bool
    {
        $class = $codebase->classlikes->getUnAliasedName($class);
        if (!$codebase->classlike_storage_provider->has($class)) {
            return false;
        }

        $storage = $codebase->classlike_storage_provider->get($class);
        $ancestor = \strtolower($codebase->classlikes->getUnAliasedName($ancestor));

        return \strtolower($storage->name) === $ancestor
            || isset($storage->parent_classes[$ancestor])
            || isset($storage->class_implements[$ancestor])
            || isset($storage->parent_interfaces[$ancestor]);
    }
}
