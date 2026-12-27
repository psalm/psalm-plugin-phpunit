<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Dataset;

use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitorAbstract;
use Psalm\CodeLocation;
use Psalm\Issue;
use Psalm\IssueBuffer;
use Psalm\StatementsSource;
use Psalm\Type;

/**
 * Finds datasets with a positional value after a named one.
 *
 * @internal
 */
final class PositionalAfterNamed
{
    /**
     * PHPUnit passes string dataset keys as named arguments, and PHP rejects a positional argument after them.
     * Only literal datasets are read: Psalm's array shapes do not keep the key order.
     *
     * @param array<array-key, Node\Stmt> $statements the body of a provider method or closure
     * @param array<array-key, string> $suppressed_issues
     */
    public static function report(
        StatementsSource $source,
        array $statements,
        string $provided_by,
        array $suppressed_issues,
    ): void {
        $visitor = new class extends NodeVisitorAbstract {
            public bool $generator = false;

            /** @var list<Array_> */
            public array $returned = [];

            /** @var list<Array_> */
            public array $yielded = [];

            #[\Override]
            public function enterNode(Node $node)
            {
                if ($node instanceof Node\FunctionLike || $node instanceof ClassLike) {
                    return NodeVisitor::DONT_TRAVERSE_CHILDREN;
                }

                $sets = $node instanceof Return_ || $node instanceof YieldFrom ? $node->expr : null;
                foreach ($sets instanceof Array_ ? $sets->items : [] as $item) {
                    if (!$item->unpack && $item->value instanceof Array_) {
                        if ($node instanceof Return_) {
                            $this->returned[] = $item->value;
                        } else {
                            $this->yielded[] = $item->value;
                        }
                    }
                }

                if ($node instanceof YieldFrom || $node instanceof Yield_) {
                    $this->generator = true;
                }

                if ($node instanceof Yield_ && $node->value instanceof Array_) {
                    $this->yielded[] = $node->value;
                }

                return null;
            }
        };
        (new NodeTraverser($visitor))->traverse($statements);

        // PHPUnit ignores the return value of a generator
        foreach ($visitor->generator ? $visitor->yielded : $visitor->returned as $dataset) {
            $named = false;
            $violated = false;
            $seen = [];
            $next = 0;
            foreach ($dataset->items as $item) {
                $key = $item->key;
                if ($item->unpack || ($key !== null && !$key instanceof String_ && !$key instanceof Int_)) {
                    continue 2;
                }

                // PHP casts keys like '1' to int
                if ($key instanceof String_ && (string) (int) $key->value !== $key->value) {
                    $named = true;
                    continue;
                }

                $position = $key === null ? $next : (int) $key->value;
                $next = \max($next, $position + 1);

                // An array keeps the place of a key's first insertion, so overwriting a positional key is harmless
                if ($named && !isset($seen[$position])) {
                    $violated = true;
                }

                $seen[$position] = true;
            }

            if ($violated) {
                IssueBuffer::accepts(new Issue\InvalidNamedArgument(
                    'Cannot use positional argument after named argument in ' . $provided_by,
                    new CodeLocation($source, $dataset),
                ), $suppressed_issues);
            }
        }
    }

    /**
     * The shape of a literal keeps the order of its keys, one declared in a docblock may not.
     *
     * @psalm-mutation-free
     */
    public static function isIn(Type\Union $dataset): bool
    {
        $shape = $dataset->isSingleAtomic() ? $dataset->getSingleAtomic() : null;
        if (!$shape instanceof Type\Atomic\TKeyedArray || $shape->from_docblock) {
            return false;
        }

        $named = false;
        foreach ($shape->properties as $key => $value) {
            if ($value->possibly_undefined) {
                continue;
            }
            if (\is_string($key)) {
                $named = true;
            } elseif ($named) {
                return true;
            }
        }

        return false;
    }
}
