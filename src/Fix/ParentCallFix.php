<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Fix;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Psalm\FileManipulation;
use Psalm\PhpUnitPlugin\PhpUnit\FixtureMethods;

/**
 * Adds the call of the parent to a fixture method: last in the tear down methods, first in the others.
 *
 * @internal
 */
final class ParentCallFix
{
    public static function of(string $code, Stmt\ClassMethod $method): ?FileManipulation
    {
        $nameLc = $method->name->toLowerString();
        $append = \str_starts_with($nameLc, 'teardown');
        // A call in a closure or of a grandparent would run the hook twice, and an early exit skip the last statement
        $prevents = static fn(Node $node): bool => $node instanceof Expr\StaticCall
            ? $node->name instanceof Node\Identifier && $node->name->toLowerString() === $nameLc
            : $append && (
                $node instanceof Stmt\Return_
                || $node instanceof Expr\Throw_
                || $node instanceof Expr\Exit_
                || $node instanceof Stmt\Goto_
            );
        if ((new NodeFinder())->findFirst($method->stmts ?? [], $prevents) !== null) {
            return null;
        }

        $call = 'parent::' . FixtureMethods::NAMES[$nameLc] . '();';
        $eol = \str_contains($code, "\r\n") ? "\r\n" : "\n";
        $first = $method->stmts[0] ?? null;
        $start = $first === null ? null : ($first->getComments()[0] ?? $first)->getStartFilePos();
        $indent = $start === null ? null : self::indent($code, $start);
        if ($start !== null && !$append) {
            return new FileManipulation($start, $start, $call . ($indent === null ? ' ' : $eol . $indent));
        }

        $close = $method->getEndFilePos();
        $closeIndent = self::indent($code, $close);
        if ($closeIndent === null) {
            return new FileManipulation($close, $close, ($code[$close - 1] === '{' ? ' ' : '') . $call . ' ');
        }

        $lineStart = $close - \strlen($closeIndent);

        return new FileManipulation($lineStart, $lineStart, ($indent ?? $closeIndent . $closeIndent) . $call . $eol);
    }

    /** @return string|null null when the code at the offset does not start its line */
    private static function indent(string $code, int $offset): ?string
    {
        $line = (int) \strrpos(\substr($code, 0, $offset), "\n") + 1;
        $indent = \substr($code, $line, $offset - $line);

        return \trim($indent, " \t") === '' ? $indent : null;
    }
}
