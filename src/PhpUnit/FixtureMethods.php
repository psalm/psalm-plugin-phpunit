<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\PhpUnit;

use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitorAbstract;

/**
 * The template methods of PHPUnit\Framework\TestCase that set up and tear down the fixture of a test.
 *
 * @internal
 */
final class FixtureMethods
{
    /** @var array<lowercase-string, string> lowercase method name => method name */
    public const NAMES = [
        'setup' => 'setUp',
        'teardown' => 'tearDown',
        'setupbeforeclass' => 'setUpBeforeClass',
        'teardownafterclass' => 'tearDownAfterClass',
        'assertpreconditions' => 'assertPreConditions',
        'assertpostconditions' => 'assertPostConditions',
    ];

    /**
     * Calls in nested closures and classes may never run, so they don't count.
     *
     * @param array<Node\Stmt> $stmts
     * @param \Closure(Name): bool $isParent whether the class named in a static call stands for the parent
     */
    public static function callsParent(array $stmts, string $methodNameLc, \Closure $isParent): bool
    {
        $visitor = new class ($methodNameLc, $isParent) extends NodeVisitorAbstract {
            public bool $found = false;

            /** @param \Closure(Name): bool $isParent */
            public function __construct(
                private readonly string $methodNameLc,
                private readonly \Closure $isParent,
            ) {}

            #[\Override]
            public function enterNode(Node $node)
            {
                if ($node instanceof Node\FunctionLike || $node instanceof Node\Stmt\ClassLike) {
                    return NodeVisitor::DONT_TRAVERSE_CHILDREN;
                }

                if (
                    $node instanceof StaticCall
                    && $node->class instanceof Name
                    && $node->name instanceof Identifier
                    && $node->name->toLowerString() === $this->methodNameLc
                    && !$node->isFirstClassCallable()
                    && ($this->isParent)($node->class)
                ) {
                    $this->found = true;

                    return NodeVisitor::STOP_TRAVERSAL;
                }

                return null;
            }
        };

        (new NodeTraverser($visitor))->traverse($stmts);

        return $visitor->found;
    }
}
