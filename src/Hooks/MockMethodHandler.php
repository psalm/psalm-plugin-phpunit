<?php

namespace Psalm\PhpUnitPlugin\Hooks;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use Psalm\Codebase;
use Psalm\CodeLocation;
use Psalm\Issue\UndefinedMethod;
use Psalm\IssueBuffer;
use Psalm\NodeTypeProvider;
use Psalm\Plugin\EventHandler\AfterExpressionAnalysisInterface;
use Psalm\Plugin\EventHandler\AfterMethodCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterExpressionAnalysisEvent;
use Psalm\Plugin\EventHandler\Event\AfterMethodCallAnalysisEvent;
use Psalm\StatementsSource;
use Psalm\Type\Atomic;
use Psalm\Type\Atomic\TKeyedArray;
use Psalm\Type\Atomic\TLiteralClassString;
use Psalm\Type\Atomic\TNamedObject;
use Psalm\Type\Union;
use Traversable;

/**
 * Reports method names that the doubled class doesn't have: PHPUnit throws for them at runtime.
 *
 * For ->method('name'), methods declared with @method and methods served by __call() are accepted, as
 * PHPUnit 11 has no way to tell them apart from real ones in a type (the same trade-off phpstan-phpunit
 * makes). The names given to createPartialMock(), onlyMethods() and the createConfigured*() factories are
 * checked against a class that is named literally, so only real methods count there.
 */
final class MockMethodHandler implements AfterExpressionAnalysisInterface, AfterMethodCallAnalysisInterface
{
    private const DOUBLE_CLASSES = [
        'phpunit\\framework\\mockobject\\mockobject',
        'phpunit\\framework\\mockobject\\stub',
    ];

    /** What expects() returns: PHPUnit 11 (Builder\*), PHPUnit 12 and 13 */
    private const EXPECTATION_BUILDERS = [
        'phpunit\\framework\\mockobject\\builder\\invocationmocker',
        'phpunit\\framework\\mockobject\\builder\\invocationstubber',
        'phpunit\\framework\\mockobject\\invocationmocker',
        'phpunit\\framework\\mockobject\\invocationstubber',
    ];

    /** The factories taking method names: whether these are the keys of a configuration */
    private const FACTORIES = [
        'phpunit\\framework\\testcase::createpartialmock' => false,
        'phpunit\\framework\\testcase::createconfiguredmock' => true,
        'phpunit\\framework\\testcase::createconfiguredstub' => true,
    ];

    /** onlyMethods() of PHPUnit 11, then of PHPUnit 12 and 13 */
    private const ONLY_METHODS = [
        'phpunit\\framework\\mockobject\\mockbuilder::onlymethods',
        'phpunit\\framework\\mockobject\\testdoublebuilder::onlymethods',
    ];

    #[\Override]
    public static function afterExpressionAnalysis(AfterExpressionAnalysisEvent $event): ?bool
    {
        $call = $event->getExpr();
        if (!$call instanceof MethodCall || !self::isNamed($call, 'method')) {
            return null;
        }

        $args = self::positionalArgs($call);
        if (\count($args) !== 1) {
            return null;
        }

        $source = $event->getStatementsSource();
        $typeProvider = $source->getNodeTypeProvider();

        // PHPUnit's expects() returns an InvocationMocker that no longer knows the doubled class
        $double = $call->var;
        if (
            $double instanceof MethodCall
            && self::isNamed($double, 'expects')
            && self::isExpectationBuilder($typeProvider->getType($double))
        ) {
            $double = $double->var;
        }

        $doubleType = $typeProvider->getType($double);
        $argType = $typeProvider->getType($args[0]->value);
        if ($doubleType === null || $argType === null || !$argType->allStringLiterals()) {
            return null;
        }

        $codebase = $event->getCodebase();
        // any member of a union can be the runtime object, so each one has to define the method
        foreach ($doubleType->getAtomicTypes() as $doubleAtomic) {
            $mockedClasses = self::mockedClasses($doubleAtomic);
            if ($mockedClasses === []) {
                continue;
            }

            foreach ($mockedClasses as $mockedClass) {
                // a doubled class with its own method() is not configured through PHPUnit's method()
                if (
                    !$codebase->classOrInterfaceExists($mockedClass)
                    || $codebase->methodExists($mockedClass . '::method')
                ) {
                    continue 2;
                }
            }

            foreach ($argType->getLiteralStrings() as $literal) {
                $methodName = $literal->value;

                // PHPUnit configures property hooks as '$name::get' and '$name::set', which Psalm cannot look up
                if (
                    !\str_starts_with($methodName, '$')
                    && !self::definesMethod($codebase, $mockedClasses, $methodName, magic: true, iterator: true)
                ) {
                    self::reportUndefinedMethod($source, $mockedClasses, $methodName, $args[0]->value);
                }
            }
        }

        return null;
    }

    #[\Override]
    public static function afterMethodCallAnalysis(AfterMethodCallAnalysisEvent $event): void
    {
        $call = $event->getExpr();
        $methodId = \strtolower($event->getDeclaringMethodId());
        $source = $event->getStatementsSource();
        $codebase = $event->getCodebase();
        $types = $source->getNodeTypeProvider();

        if (isset(self::FACTORIES[$methodId])) {
            $args = self::positionalArgs($call);
            if (\count($args) === 2) {
                self::checkNames(
                    $codebase,
                    $source,
                    self::exactClasses($types->getType($args[0]->value)),
                    $args[1]->value,
                    self::FACTORIES[$methodId],
                );
            }
        } elseif ($call instanceof MethodCall && \in_array($methodId, self::ONLY_METHODS, true)) {
            $builder = self::getMockBuilderCall($codebase, $types, $call);
            if ($builder === null) {
                return;
            }

            $builderArgs = self::positionalArgs($builder);
            $args = self::positionalArgs($call);
            if (\count($builderArgs) === 1 && \count($args) === 1) {
                self::checkNames(
                    $codebase,
                    $source,
                    self::exactClasses($types->getType($builderArgs[0]->value)),
                    $args[0]->value,
                    false,
                );
            }
        }
    }

    /**
     * The getMockBuilder() call that names the class of an onlyMethods() chain. A stored MockBuilder<Foo> may build a
     * subclass, and another class's own getMockBuilder() may build anything.
     */
    private static function getMockBuilderCall(
        Codebase $codebase,
        NodeTypeProvider $types,
        MethodCall $onlyMethods,
    ): ?MethodCall {
        $call = $onlyMethods->var;
        while ($call instanceof MethodCall && self::isMockBuilder($types->getType($call))) {
            if (!self::isNamed($call, 'getmockbuilder')) {
                $call = $call->var;
                continue;
            }

            if (!$call->var instanceof Variable || $call->var->name !== 'this') {
                return null;
            }

            foreach ($types->getType($call->var)?->getAtomicTypes() ?? [] as $atomic) {
                $declaring = $atomic instanceof TNamedObject
                    ? $codebase->getDeclaringMethodId($atomic->value . '::getmockbuilder')
                    : null;
                if (\strtolower($declaring ?? '') !== 'phpunit\\framework\\testcase::getmockbuilder') {
                    return null;
                }
            }

            return $call;
        }

        return null;
    }

    /**
     * @psalm-pure
     */
    private static function isMockBuilder(?Union $type): bool
    {
        if ($type === null || \count($type->getAtomicTypes()) !== 1) {
            return false;
        }

        $atomic = $type->getSingleAtomic();

        return $atomic instanceof TNamedObject
            && \strtolower($atomic->value) === 'phpunit\\framework\\mockobject\\mockbuilder';
    }

    /**
     * @return array<Arg> [] for a first class callable and for unpacked or named arguments
     */
    private static function positionalArgs(CallLike $call): array
    {
        if ($call->isFirstClassCallable()) {
            return [];
        }

        $args = $call->getArgs();
        foreach ($args as $arg) {
            if ($arg->unpack || $arg->name !== null) {
                return [];
            }
        }

        return $args;
    }

    /**
     * @return list<string> the classes of Foo::class literals, which cannot stand for a child class
     * @psalm-mutation-free
     */
    private static function exactClasses(?Union $type): array
    {
        $classes = [];
        foreach ($type?->getAtomicTypes() ?? [] as $atomic) {
            if ($atomic instanceof TLiteralClassString && $atomic->definite_class) {
                $classes[] = $atomic->value;
            }
        }

        return $classes;
    }

    /**
     * Checks the literal method names of a list, or the keys of a configuration, against each class.
     *
     * @param list<string> $classes
     */
    private static function checkNames(
        Codebase $codebase,
        StatementsSource $source,
        array $classes,
        Expr $arg,
        bool $configuration,
    ): void {
        $type = $source->getNodeTypeProvider()->getType($arg);
        if ($type === null || \count($type->getAtomicTypes()) !== 1) {
            return;
        }

        $array = $type->getSingleAtomic();
        if (!$array instanceof TKeyedArray) {
            return;
        }

        $names = [];
        foreach ($array->properties as $key => $value) {
            // a name that is only there on some paths may never reach PHPUnit
            if ($value->possibly_undefined) {
                continue;
            }

            if ($configuration) {
                if (\is_string($key)) {
                    $names[] = $key;
                }
            } elseif ($value->allStringLiterals()) {
                foreach ($value->getLiteralStrings() as $literal) {
                    $names[] = $literal->value;
                }
            }
        }

        foreach ($classes as $class) {
            if (!$codebase->classOrInterfaceExists($class)) {
                continue;
            }

            $storage = $codebase->classlike_storage_provider->get($codebase->classlikes->getUnAliasedName($class));
            // ReflectionClass::hasMethod() also finds the private methods of parents
            $hierarchy = [$class, ...\array_values($storage->parent_classes)];
            // a stub may leave out real methods
            $magic = $storage->stubbed;
            foreach ([...$storage->parent_classes, ...$storage->class_implements, ...$storage->parent_interfaces] as $ancestor) {
                $magic = $magic || $codebase->classlike_storage_provider->has($ancestor)
                    && $codebase->classlike_storage_provider->get($ancestor)->stubbed;
            }

            foreach ($names as $name) {
                if (
                    !\str_contains($name, '::')
                    && !self::definesMethod($codebase, $hierarchy, $name, $magic, iterator: $configuration)
                ) {
                    $node = self::nameNode($source->getNodeTypeProvider(), $arg, $name, $configuration);
                    self::reportUndefinedMethod($source, [$class], $name, $node);
                }
            }
        }
    }

    /**
     * @param list<string> $classes the classes, any of which may declare the method
     * @param bool $magic whether @method and __call() methods count
     * @param bool $iterator whether the double gets the methods PHPUnit adds to a Traversable
     */
    private static function definesMethod(
        Codebase $codebase,
        array $classes,
        string $name,
        bool $magic,
        bool $iterator,
    ): bool {
        if ($iterator) {
            foreach ($classes as $class) {
                if (self::getsIteratorMethods($codebase, $class)) {
                    $classes[] = \Iterator::class;
                }
            }
        }

        foreach ($classes as $class) {
            // No code location or source on purpose: mocking a method by name is not a call, so it must not
            // make the method "used" for dead code detection.
            if (
                $codebase->methodExists($class . '::' . $name, with_pseudo: $magic)
                || $magic && $codebase->methodExists($class . '::__call')
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return Expr the array item naming the method, or the whole argument when the array is not written there
     */
    private static function nameNode(NodeTypeProvider $types, Expr $arg, string $name, bool $configuration): Expr
    {
        foreach ($arg instanceof Array_ ? $arg->items : [] as $item) {
            $node = $configuration ? $item->key : $item->value;
            if ($node === null) {
                continue;
            }

            $type = $types->getType($node);
            if ($type?->isSingleStringLiteral() && $type->getSingleStringLiteral()->value === $name) {
                return $node;
            }
        }

        return $arg;
    }

    /**
     * @param non-empty-list<string> $classes
     */
    private static function reportUndefinedMethod(
        StatementsSource $source,
        array $classes,
        string $name,
        Expr $node,
    ): void {
        IssueBuffer::accepts(
            new UndefinedMethod(
                \sprintf('Trying to mock an undefined method %s::%s()', \implode('&', $classes), $name),
                new CodeLocation($source, $node),
                $classes[0] . '::' . $name,
            ),
            $source->getSuppressedIssues(),
        );
    }

    /**
     * @return list<string> the doubled classes of a "Foo&MockObject" / "Stub&Foo" type, or [] if it is not
     *                      a test double (or a template whose doubled classes are not known)
     * @psalm-pure
     */
    private static function mockedClasses(Atomic $atomic): array
    {
        if (!$atomic instanceof TNamedObject) {
            return [];
        }

        $isDouble = false;
        $mocked = [];
        foreach ([$atomic, ...$atomic->getIntersectionTypes()] as $part) {
            if (!$part instanceof TNamedObject) {
                return [];
            }

            if (\in_array(\strtolower($part->value), self::DOUBLE_CLASSES, true)) {
                $isDouble = true;
            } else {
                $mocked[] = $part->value;
            }
        }

        return $isDouble ? $mocked : [];
    }

    /**
     * Mirrors PHPUnit's Generator::testDouble() and generateCodeForTestDoubleClass().
     */
    private static function getsIteratorMethods(Codebase $codebase, string $class): bool
    {
        if (\strtolower($class) === 'traversable') {
            return true;
        }

        return $codebase->interfaceExists($class)
            && $codebase->interfaceExtends($class, \Traversable::class)
            && !$codebase->interfaceExtends($class, \Iterator::class)
            && !$codebase->interfaceExtends($class, \IteratorAggregate::class);
    }

    /**
     * Tells PHPUnit's expectation builders apart from a domain class that has its own expects() and method().
     *
     * @psalm-pure
     */
    private static function isExpectationBuilder(?Union $type): bool
    {
        if ($type === null || \count($type->getAtomicTypes()) !== 1) {
            return false;
        }

        $atomic = $type->getSingleAtomic();

        return $atomic instanceof TNamedObject
            && \in_array(\strtolower($atomic->value), self::EXPECTATION_BUILDERS, true);
    }

    /**
     * @psalm-mutation-free
     */
    private static function isNamed(MethodCall $call, string $name): bool
    {
        return $call->name instanceof Identifier && \strtolower($call->name->name) === $name;
    }
}
