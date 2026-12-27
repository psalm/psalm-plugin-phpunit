<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Hooks;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Psalm\FileManipulation;
use Psalm\Internal\Analyzer\ClassLikeAnalyzer;
use Psalm\Internal\Analyzer\ScopeAnalyzer;
use Psalm\Internal\Provider\NodeDataProvider;
use Psalm\PhpUnitPlugin\FixtureMethods;
use Psalm\PhpUnitPlugin\NodeSearch;
use Psalm\Plugin\EventHandler\AfterFunctionLikeAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterFunctionLikeAnalysisEvent;
use Psalm\Storage\MethodStorage;

/**
 * The Psalter fix of MissingParentCallHandler: `parent::tearDown()` and `parent::tearDownAfterClass()` go last, the
 * other calls first.
 *
 * Whether the end of a method is always reached depends on the types in its body, which are gone once its class is
 * analysed, so it is kept by method.
 */
final class ParentCallFixHandler implements AfterFunctionLikeAnalysisInterface
{
    /** @var \WeakMap<object, bool>|null */
    private static ?\WeakMap $reachesEnd = null;

    #[\Override]
    public static function afterStatementAnalysis(AfterFunctionLikeAnalysisEvent $event): ?bool
    {
        $method = $event->getStmt();
        $nodes = $event->getNodeTypeProvider();
        if (
            $method instanceof ClassMethod
            && $nodes instanceof NodeDataProvider
            && \str_starts_with($method->name->toLowerString(), 'teardown')
        ) {
            $stmts = $method->stmts ?? [];
            /** @var \WeakMap<object, bool> $reachesEnd */
            $reachesEnd = self::$reachesEnd ?? new \WeakMap();
            // The control actions leave out what an expression does, and a goto may skip the last statement
            $leaves = static fn(Node $node): bool => $node instanceof Expr\Throw_
                || $node instanceof Expr\Exit_
                || $node instanceof Node\Stmt\Goto_
                || ($node instanceof Expr\CallLike && $nodes->getType($node)?->isNever() === true);
            $reachesEnd[$event->getFunctionlikeStorage()] = !NodeSearch::contains($stmts, $leaves, inClosures: false)
                && ScopeAnalyzer::getControlActions($stmts, $nodes, []) === [ScopeAnalyzer::ACTION_NONE];
            self::$reachesEnd = $reachesEnd;
        }

        return null;
    }

    /** @return FileManipulation|null null when the call may be skipped, run twice or be invalid */
    public static function fix(
        string $code,
        ClassLike $class,
        ClassMethod $method,
        MethodStorage $storage,
        MethodStorage $parent,
    ): ?FileManipulation {
        $name = $method->name->toLowerString();
        $append = \str_starts_with($name, 'teardown');
        $callsHook = static fn(Node $node): bool => $node instanceof Expr\StaticCall
            && (!$node->name instanceof Node\Identifier || $node->name->toLowerString() === $name);
        if (
            ($parent->required_param_count ?? 0) > 0
            || $parent->visibility === ClassLikeAnalyzer::VISIBILITY_PRIVATE
            || ($append && !(self::$reachesEnd[$storage] ?? false))
            || NodeSearch::contains($method->stmts ?? [], $callsHook, inClosures: true)
        ) {
            return null;
        }

        $call = 'parent::' . FixtureMethods::NAMES[$name] . '();';
        $close = $method->getEndFilePos();
        $header = $method->returnType ?? $method->params[\count($method->params) - 1] ?? $method->name;
        $open = $header->getEndFilePos() + 1;
        foreach (\PhpToken::tokenize('<?php ' . \substr($code, $open, $close - $open)) as $token) {
            if ($token->text === '{') {
                $open += $token->pos - \strlen('<?php ') + 1;
                break;
            }
        }

        $closeIndent = self::indent($code, $close);
        if ($closeIndent === null && ($append || !\str_contains(\substr($code, $open, $close - $open), "\n"))) {
            $at = $append ? $close : $open;
            $pad = \ctype_space($code[$append ? $close - 1 : $open]) ? '' : ' ';

            return new FileManipulation($at, $at, $append ? $pad . $call . ' ' : ' ' . $call . $pad);
        }

        // A comment on the line of the brace stays there
        $comment = '~\G[ \t]*(?:(?://|#(?!\[))(?:(?!\?>)[^\r\n])*|/\*(?:(?!\*/)[^\r\n])*\*/[ \t]*)(?=\r?\n)~';
        $open += \preg_match($comment, $code, $matches, 0, $open) === 1 ? \strlen($matches[0]) : 0;
        $first = $method->stmts[0] ?? null;
        $indent = $first === null ? null : self::indent($code, ($first->getComments()[0] ?? $first)->getStartFilePos());
        if ($indent === null) {
            $outer = (string) self::indent($code, $method->getStartFilePos());
            $unit = \substr($outer, \strlen((string) self::indent($code, $class->getStartFilePos())));
            $indent = $outer . ($unit === '' ? '    ' : $unit);
        }

        $eol = \str_contains($code, "\r\n") ? "\r\n" : "\n";
        $at = $append ? $close - \strlen($closeIndent) : $open;

        return new FileManipulation($at, $at, $append ? $indent . $call . $eol : $eol . $indent . $call);
    }

    /** @return string|null null when the code at the offset does not start its line */
    private static function indent(string $code, int $offset): ?string
    {
        $line = (int) \strrpos(\substr($code, 0, $offset), "\n") + 1;
        $indent = \substr($code, $line, $offset - $line);

        return \trim($indent, " \t") === '' ? $indent : null;
    }
}
