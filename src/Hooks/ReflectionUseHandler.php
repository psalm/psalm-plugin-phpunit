<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Hooks;

use Psalm\CodeLocation;
use Psalm\Plugin\EventHandler\AfterClassLikeAnalysisInterface;
use Psalm\Plugin\EventHandler\AfterMethodCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeAnalysisEvent;
use Psalm\Plugin\EventHandler\Event\AfterMethodCallAnalysisEvent;
use Psalm\Type\Atomic\TNamedObject;

/**
 * Marks as used what PHPUnit reaches through reflection: the comparison methods of assertObjectEquals() and the
 * extensions of the PHPUnit configuration. TestCaseHandler does it for the metadata of tests.
 */
final class ReflectionUseHandler implements AfterClassLikeAnalysisInterface, AfterMethodCallAnalysisInterface
{
    /**
     * Name and position of the argument that has the comparison method, whose name is the next argument. The one of
     * objectEquals() is the expected object, but the method takes an object of its own class.
     */
    private const OBJECT_COMPARISONS = [
        'phpunit\\framework\\assert::assertobjectequals' => ['actual', 1],
        'phpunit\\framework\\assert::assertobjectnotequals' => ['actual', 1],
        'phpunit\\framework\\assert::objectequals' => ['object', 0],
    ];

    #[\Override]
    public static function afterMethodCallAnalysis(AfterMethodCallAnalysisEvent $event): void
    {
        $comparison = self::OBJECT_COMPARISONS[\strtolower($event->getDeclaringMethodId())] ?? null;
        $call = $event->getExpr();
        if ($comparison === null || $call->isFirstClassCallable()) {
            return;
        }

        $args = [];
        foreach ($call->getArgs() as $position => $arg) {
            if ($arg->unpack) {
                return;
            }
            $args[$arg->name?->toString() ?? $position] = $arg->value;
        }

        [$name, $position] = $comparison;
        $object = $args[$name] ?? $args[$position] ?? null;
        $method = $args['method'] ?? $args[$position + 1] ?? null;
        $source = $event->getStatementsSource();
        $types = $source->getNodeTypeProvider();

        $method_names = ['equals'];
        if ($method !== null) {
            $method_names = [];
            foreach ($types->getType($method)?->getLiteralStrings() ?? [] as $literal) {
                $method_names[] = $literal->value;
            }
        }

        $codebase = $event->getCodebase();
        foreach ($object === null ? [] : $types->getType($object)?->getAtomicTypes() ?? [] as $atomic) {
            foreach ([$atomic, ...($atomic instanceof TNamedObject ? $atomic->extra_types : [])] as $type) {
                if (!$type instanceof TNamedObject) {
                    continue;
                }

                foreach ($method_names as $method_name) {
                    $method_id = $codebase->getDeclaringMethodId($type->value . '::' . $method_name);
                    if ($method_id !== null) {
                        $codebase->addReferenceToFunctionLike(
                            \strtolower($method_id),
                            new CodeLocation($source, $call),
                            $event->getContext(),
                            is_return_value_used: true,
                        );
                    }
                }
            }
        }
    }

    #[\Override]
    public static function afterStatementAnalysis(AfterClassLikeAnalysisEvent $event)
    {
        $codebase = $event->getCodebase();
        $storage = $event->getClasslikeStorage();
        $name_lc = \strtolower($storage->name);

        if (!isset(TestCaseHandler::getExtensionClasses($codebase->config->base_dir)[$name_lc])) {
            return null;
        }

        // The class's own file stands for the PHPUnit configuration: Psalm drops the references of other files
        $file_path = $event->getStatementsSource()->getFilePath();
        $codebase->addReferenceToClass($name_lc, file_path: $file_path);
        $constructor_id = $codebase->getDeclaringMethodId($storage->name . '::__construct');
        if ($constructor_id !== null) {
            $codebase->addReferenceToFunctionLike(\strtolower($constructor_id), file_path: $file_path);
        }

        return null;
    }
}
