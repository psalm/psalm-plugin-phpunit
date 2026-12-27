<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Dataset;

use Psalm\Internal\Type\TypeArgumentProjection;
use Psalm\Type\Atomic\TGenericObject;
use Psalm\Type\MutableTypeVisitor;
use Psalm\Type\TypeNode;
use Psalm\Type\Union;

/**
 * A test receives the objects that its provider has just built, so they fit a parameter with wider type arguments, as
 * the `new` expression would in a direct call. The `@return` type of the provider only has their concrete types, which
 * don't fit an invariant template.
 *
 * @internal
 */
final class FreshObjects extends MutableTypeVisitor
{
    public static function of(Union $type): Union
    {
        (new self())->traverse($type);

        return $type;
    }

    #[\Override]
    protected function enterNode(TypeNode &$type): ?int
    {
        if ($type instanceof TGenericObject) {
            $type = $type->setProjections(
                $type->getProjections() + \array_map(
                    static fn(Union $_): TypeArgumentProjection => TypeArgumentProjection::Inferred,
                    $type->type_params,
                ),
            );
        }

        return null;
    }
}
