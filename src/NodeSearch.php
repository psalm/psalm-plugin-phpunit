<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin;

use PhpParser\Node;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitorAbstract;

/**
 * @internal
 */
final class NodeSearch extends NodeVisitorAbstract
{
    private bool $found = false;

    /** @param \Closure(Node): bool $matches */
    private function __construct(private readonly \Closure $matches, private readonly bool $inClosures) {}

    /**
     * Whether the code of a function has a node that matches. Nested classes are other scopes and never searched.
     *
     * @param array<Node\Stmt> $stmts
     * @param \Closure(Node): bool $matches
     */
    public static function contains(array $stmts, \Closure $matches, bool $inClosures): bool
    {
        $search = new self($matches, $inClosures);
        (new NodeTraverser($search))->traverse($stmts);

        return $search->found;
    }

    #[\Override]
    public function enterNode(Node $node)
    {
        if ($node instanceof Node\Stmt\ClassLike || (!$this->inClosures && $node instanceof Node\FunctionLike)) {
            return NodeVisitor::DONT_TRAVERSE_CHILDREN;
        }

        $this->found = ($this->matches)($node);

        return $this->found ? NodeVisitor::STOP_TRAVERSAL : null;
    }
}
