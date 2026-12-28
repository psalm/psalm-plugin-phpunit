<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\PhpUnit;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;

/**
 * @internal
 */
final class Arguments
{
    /**
     * @param array<array-key, Node> $args
     * @return array<array-key, Expr> named arguments by name, the others by position
     *
     * @psalm-mutation-free
     */
    public static function byName(array $args): array
    {
        $by_name = [];
        foreach ($args as $position => $arg) {
            if ($arg instanceof Arg) {
                $by_name[$arg->name?->toString() ?? $position] = $arg->value;
            }
        }

        return $by_name;
    }
}
