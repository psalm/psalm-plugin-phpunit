<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin;

use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;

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
        return NodeSearch::contains(
            $stmts,
            static fn(Node $node): bool => $node instanceof StaticCall
                && $node->class instanceof Name
                && $node->name instanceof Identifier
                && $node->name->toLowerString() === $methodNameLc
                && !$node->isFirstClassCallable()
                && $isParent($node->class),
            inClosures: false,
        );
    }
}
