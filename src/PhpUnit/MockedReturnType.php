<?php

namespace Psalm\PhpUnitPlugin\PhpUnit;

use Psalm\Codebase;
use Psalm\Internal\Type\Comparator\UnionTypeComparator;
use Psalm\Internal\Type\TypeExpander;
use Psalm\Type;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Union;

/**
 * The native return type of a doubled method, as PHPUnit applies it to the values configured for the method
 * (ConfigurableMethod::mayReturn()).
 */
final class MockedReturnType
{
    /**
     * @return Union|null null if the class does not declare the method, mixed if PHPUnit's check cannot be told
     */
    public static function of(Codebase $codebase, string $class, string $method): ?Union
    {
        $declaring_id = $codebase->getDeclaringMethodId($class . '::' . $method);
        $appearing_id = $codebase->getAppearingMethodId($class . '::' . $method);
        if ($declaring_id === null || $appearing_id === null) {
            return null;
        }

        [$declaring_class, $declaring_method] = \explode('::', $declaring_id);
        $storage = $codebase->classlike_storage_provider->get($declaring_class);
        $type = ($storage->methods[\strtolower($declaring_method)] ?? null)?->signature_return_type;

        // a stub may declare another type than the class PHPUnit reflects
        if ($type === null || !$storage->user_defined || $storage->stubbed) {
            return Type::getMixed();
        }

        // in a trait, self is the class using it
        $self = \explode('::', $appearing_id)[0];

        return TypeExpander::expandUnion(
            $codebase,
            $type,
            $self,
            $class,
            $codebase->classlike_storage_provider->get($self)->parent_class,
            final: true,
        );
    }

    /** Whether some value of the type fits. Anything Psalm cannot decide does. */
    public static function mayAccept(Codebase $codebase, Union $declared, Union $value): bool
    {
        if ($value->isNever()) {
            return true;
        }

        if ($declared->isVoid() || $declared->isNever()) {
            return false;
        }

        // PHPUnit's null member of a union takes any value, so only ?T is checked. A scalar stands for several members.
        if (
            $declared->isNullable()
            && (\count($declared->getAtomicTypes()) > 2 || $declared->hasType('scalar'))
        ) {
            return true;
        }

        foreach ([...$value->getAtomicTypes(), ...$declared->getAtomicTypes()] as $atomic) {
            if (
                $atomic instanceof TNamedObject
                && !$codebase->classlikes->classOrInterfaceOrEnumExists($atomic->value)
            ) {
                return true;
            }
        }

        return UnionTypeComparator::canExpressionTypesBeIdentical($codebase, $value, $declared);
    }
}
