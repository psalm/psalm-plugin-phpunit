<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Hooks;

use function count;

use PhpParser\BuilderFactory;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitorAbstract;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\AfterClass;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\BeforeClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\DependsExternal;
use PHPUnit\Framework\Attributes\DependsExternalUsingDeepClone;
use PHPUnit\Framework\Attributes\DependsExternalUsingShallowClone;
use PHPUnit\Framework\Attributes\DependsUsingDeepClone;
use PHPUnit\Framework\Attributes\DependsUsingShallowClone;
use PHPUnit\Framework\Attributes\PostCondition;
use PHPUnit\Framework\Attributes\PreCondition;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\TestWithJson;
use Psalm\Aliases;
use Psalm\Codebase;
use Psalm\CodeLocation;
use Psalm\Internal\Analyzer\ClassLikeAnalyzer;
use Psalm\Internal\Analyzer\Statements\Expression\SimpleTypeInferer;
use Psalm\Internal\FileManipulation\FileManipulationBuffer;
use Psalm\Internal\MethodIdentifier;
use Psalm\Internal\Provider\NodeDataProvider;
use Psalm\Internal\Type\Comparator\TypeComparisonResult;
use Psalm\Internal\Type\Comparator\UnionTypeComparator;
use Psalm\Internal\Type\TemplateResult;
use Psalm\Internal\Type\TypeExpander;
use Psalm\Issue;
use Psalm\IssueBuffer;
use Psalm\PhpUnitPlugin\DataProviderFix;
use Psalm\PhpUnitPlugin\Dataset\DatasetBinding;
use Psalm\PhpUnitPlugin\Dataset\TemplateInference;
use Psalm\PhpUnitPlugin\DocblockSpecials;
use Psalm\PhpUnitPlugin\FixtureMethods;
use Psalm\PhpUnitPlugin\Issue\InvalidDataProvider;
use Psalm\PhpUnitPlugin\Issue\InvalidPhpUnitAnnotation;
use Psalm\PhpUnitPlugin\PhpUnitVersion;
use Psalm\PhpUnitPlugin\Suppressions;
use Psalm\Plugin\EventHandler\AfterClassLikeAnalysisInterface;
use Psalm\Plugin\EventHandler\AfterClassLikeVisitInterface;
use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\AfterMethodCallAnalysisInterface;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeAnalysisEvent;
use Psalm\Plugin\EventHandler\Event\AfterClassLikeVisitEvent;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
use Psalm\Plugin\EventHandler\Event\AfterMethodCallAnalysisEvent;
use Psalm\StatementsSource;
use Psalm\Storage\ClassLikeStorage;
use Psalm\Storage\FunctionLikeParameter;
use Psalm\Storage\MethodStorage;
use Psalm\Type;
use Psalm\Type\Atomic\TNull;

final class TestCaseHandler implements
    AfterClassLikeVisitInterface,
    AfterClassLikeAnalysisInterface,
    AfterCodebasePopulatedInterface,
    AfterMethodCallAnalysisInterface
{
    /** @var array<class-string, bool> attribute class => whether it names the target class explicitly */
    private const DEPENDS_ATTRIBUTES = [
        Depends::class => false,
        DependsUsingDeepClone::class => false,
        DependsUsingShallowClone::class => false,
        DependsExternal::class => true,
        DependsExternalUsingDeepClone::class => true,
        DependsExternalUsingShallowClone::class => true,
    ];

    /** @var array<string, list<string>> test suite paths by base directory */
    private static array $test_suite_paths = [];

    private const DATA_PROVIDER_CLOSURE = 'PHPUnit\\Framework\\Attributes\\DataProviderClosure';

    private const EXPECT_EXCEPTION_METHODS = [
        'phpunit\\framework\\testcase::expectexception' => true,
        'phpunit\\framework\\testcase::expectexceptioncode' => true,
        'phpunit\\framework\\testcase::expectexceptionmessage' => true,
        'phpunit\\framework\\testcase::expectexceptionmessagematches' => true,
        'phpunit\\framework\\testcase::expectexceptionobject' => true,
    ];

    /**
     * PHPUnit's own exceptions are handled by the test runner, nobody documents or catches them in tests.
     * Psalm matches a thrown class only against listed parent classes, so classes that merely implement one of
     * the interfaces are listed on their own.
     */
    private const IGNORED_EXCEPTIONS = [
        'PHPUnit\\Exception',
        'PHPUnit\\Framework\\Exception',
        'PHPUnit\\Framework\\MockObject\\Exception',
        'PHPUnit\\Framework\\MockObject\\ReflectionException',
        'PHPUnit\\Framework\\MockObject\\RuntimeException',
        'PHPUnit\\Event\\NoPreviousThrowableException',
        'PHPUnit\\Util\\Exception',
        'PHPUnit\\Util\\InvalidJsonException',
        'PHPUnit\\Util\\Xml\\XmlException',
    ];

    /**
     * Statements after expectException*() may exist only to throw, so their results are unused and PHPUnit catches
     * the exception.
     */
    #[\Override]
    public static function afterMethodCallAnalysis(AfterMethodCallAnalysisEvent $event): void
    {
        if (!isset(self::EXPECT_EXCEPTION_METHODS[\strtolower($event->getDeclaringMethodId())])) {
            return;
        }

        // PHPUnit stores the expectation on the receiver, so only the current test's own expectations count.
        $expr = $event->getExpr();
        $isOwnExpectation = $expr instanceof MethodCall
            ? $expr->var instanceof Variable && $expr->var->name === 'this'
            : $expr->class instanceof Name
                && \in_array(\strtolower($expr->class->toString()), ['self', 'static', 'parent'], true);
        if (!$isOwnExpectation) {
            return;
        }

        $event->getStatementsSource()->addSuppressedIssues([
            'UnusedFunctionCall',
            'UnusedMethodCall',
            'MissingThrowsDocblock',
        ]);
    }

    #[\Override]
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event)
    {
        $codebase = $event->getCodebase();

        foreach (self::IGNORED_EXCEPTIONS as $exception) {
            $codebase->config->ignored_exceptions_and_descendants[$exception] = true;
            $codebase->config->ignored_exceptions_and_descendants_in_global_scope[$exception] = true;
        }

        $test_paths = self::getTestSuitePaths($codebase->config->base_dir);
        foreach ($codebase->classlike_storage_provider->getAll() as $name => $storage) {
            if ($name === 'phpunit\framework\testcase') {
                // The hooks test cases override (setUp(), tearDown()...) only run from the command line too
                $storage->cli_only = true;
                continue;
            }

            // The test cases implementing an interface of the test suites only run from the command line, so its
            // methods do too. Its other implementers aren't affected, and @api code is meant for the users.
            if ($storage->is_interface) {
                if (!$storage->public_api
                    && $storage->location !== null
                    && self::isInPaths($storage->location->file_path, $test_paths)
                ) {
                    $storage->cli_only = true;
                }

                continue;
            }

            if (!$codebase->classExtends($name, 'PHPUnit\Framework\TestCase')) {
                continue;
            }

            // PHPUnit only runs from the command line. Psalm reads the flag from the class whose method is analysed
            // (or that uses the trait), not from its parents, so every test case gets it.
            $storage->cli_only = true;

            if (self::hasInitializers($codebase, $storage)) {
                $storage->suppressed_issues[] = 'MissingConstructor';
            }
        }

        self::markTestCodeInternal($codebase);
    }

    /**
     * The users of a project can't use its test suites or test cases.
     */
    private static function markTestCodeInternal(Codebase $codebase): void
    {
        $test_paths = self::getTestSuitePaths($codebase->config->base_dir);

        $test_classes = [];
        $namespaces = [];
        foreach ($codebase->classlike_storage_provider->getAll() as $name => $storage) {
            $file_path = $storage->location?->file_path;
            // code marked @api is meant for the users of the project, even in a test suite
            if ($file_path === null
                || $storage->internal
                || $storage->public_api
                || !$codebase->config->isInProjectDirs($file_path)
            ) {
                continue;
            }

            // an abstract test case outside the test suites may be shipped for the users of the library to extend
            if (!self::isInPaths($file_path, $test_paths)
                && ($storage->abstract || !$codebase->classExtends($name, 'PHPUnit\Framework\TestCase'))
            ) {
                continue;
            }

            // Psalm can't make code of the global namespace internal
            $namespace = \strstr($storage->name, '\\', true);
            if ($namespace === false || $namespace === '') {
                continue;
            }

            $namespaces[$namespace] = $namespace;
            $test_classes[] = $storage;
        }

        // test code may use the test code of every other namespace
        $namespaces = \array_values($namespaces);
        foreach ($test_classes as $storage) {
            $storage->internal = $namespaces;
        }
    }

    /**
     * The directories and files of the test suites in the PHPUnit configuration PHPUnit would use.
     *
     * @return list<string>
     *
     * @internal
     */
    public static function getTestSuitePaths(string $base_dir): array
    {
        return self::$test_suite_paths[$base_dir] ??= self::readTestSuitePaths($base_dir);
    }

    /** @return list<string> */
    private static function readTestSuitePaths(string $base_dir): array
    {
        $config = false;
        foreach (['phpunit.xml', 'phpunit.dist.xml', 'phpunit.xml.dist'] as $file_name) {
            $config_path = $base_dir . \DIRECTORY_SEPARATOR . $file_name;
            if (\is_file($config_path)) {
                $config = @\simplexml_load_file($config_path);
                break;
            }
        }

        if ($config === false) {
            return [];
        }

        $nodes = $config->xpath('/phpunit/testsuites/testsuite/directory|/phpunit/testsuites/testsuite/file');
        if (!\is_array($nodes)) {
            return [];
        }

        $paths = [];
        foreach ($nodes as $path) {
            $path = \trim((string) $path);
            if ($path === '') {
                continue;
            }

            if ($path[0] !== '/' && !\preg_match('~^[A-Za-z]:[\\\\/]~', $path)) {
                $path = $base_dir . \DIRECTORY_SEPARATOR . $path;
            }

            // PHPUnit expands wildcards in the paths of test suites
            $matches = \glob($path, \GLOB_NOSORT);
            if ($matches === false) {
                continue;
            }

            foreach ($matches as $match) {
                $real_path = \realpath($match);
                if ($real_path !== false) {
                    $paths[] = $real_path;
                }
            }
        }

        return $paths;
    }

    /**
     * @param list<string> $paths
     *
     * @internal
     */
    public static function isInPaths(string $file_path, array $paths): bool
    {
        if ($paths === []) {
            return false;
        }

        $real_path = \realpath($file_path);
        if ($real_path !== false) {
            $file_path = $real_path;
        }
        foreach ($paths as $path) {
            if ($file_path === $path || \str_starts_with($file_path, $path . \DIRECTORY_SEPARATOR)) {
                return true;
            }
        }

        return false;
    }

    /**
     * By now Psalm has merged the methods of parents and traits, with their aliases and exclusions, into the class.
     */
    private static function hasInitializers(Codebase $codebase, ClassLikeStorage $storage): bool
    {
        $before_by_class = [];
        foreach ($storage->declaring_method_ids as $name_lc => $method_id) {
            if ($name_lc === 'setup') {
                if (\strtolower($method_id->fq_class_name) !== 'phpunit\framework\testcase') {
                    return true;
                }
                continue;
            }

            // Most methods come from a handful of declaring classes
            if (!isset($before_by_class[$method_id->fq_class_name])) {
                $declaring = $codebase->classlike_storage_provider->get($method_id->fq_class_name);
                $meta = (array) ($declaring->custom_metadata[__NAMESPACE__] ?? []);
                $before_by_class[$method_id->fq_class_name] = (array) ($meta['before'] ?? []);
            }

            if (isset($before_by_class[$method_id->fq_class_name][$method_id->method_name])) {
                return true;
            }
        }

        return false;
    }

    #[\Override]
    public static function afterClassLikeVisit(AfterClassLikeVisitEvent $event)
    {
        $class_node = $event->getStmt();
        $class_storage = $event->getStorage();
        $statements_source = $event->getStatementsSource();
        $codebase = $event->getCodebase();
        $aliases = $statements_source->getAliases();

        // Psalm 7 seals methods by default, so ObjectProphecy::__call() is ignored
        if (\strtolower($class_storage->name) === 'prophecy\\prophecy\\objectprophecy') {
            $class_storage->sealed_methods = false;
        }

        $metadata = (array) ($class_storage->custom_metadata[__NAMESPACE__] ?? []);
        $before = self::getBeforeMethods($class_storage, $class_node, $aliases);
        if ($before !== []) {
            $metadata['before'] = $before;
        }

        $file_path = $statements_source->getFilePath();
        $file_storage = $codebase->file_storage_provider->get($file_path);

        $with_metadata = [];
        foreach ($class_node->getMethods() as $method) {
            // any attribute: at analysis, the aliases also hold the imports written after the class
            if ($method->attrGroups === [] && !DocblockSpecials::mayHoldTags($method)) {
                continue;
            }
            $with_metadata[$method->name->toLowerString()] = true;

            $providers = self::getDataProviders($method, $aliases, $aliases, $class_storage);
            foreach ($providers as $provider) {
                if ($provider['class'] === null) {
                    continue;
                }
                $codebase->queueClassLikeForScanning($provider['class']);
                $file_storage->referenced_classlikes[\strtolower($provider['class'])] = $provider['class'];
            }

            $method_storage = $class_storage->methods[\strtolower($method->name->name)] ?? null;
            if (
                $method_storage === null
                || $providers === []
                || \count($providers) < self::countProviderAttributes($method, $aliases)
            ) {
                continue;
            }

            $test_specials = self::getSpecials($method, $aliases);
            $method_storage->custom_metadata[DataProviderNarrowingHandler::METADATA_KEY] = [
                // the test's own class is resolved at analysis, where a trait method has the class that uses it
                'providers' => \array_map(
                    static fn(array $provider): array => [$provider['class'] ?? '', $provider['method']],
                    $providers,
                ),
                'test' => isset($test_specials['test']),
                'depends' => self::getDependencyTargets($method, $aliases, $class_storage) !== [],
            ];
        }

        // a stub and the file it refines are visited into the same storage, the set covers both
        $metadata['with_metadata'] = $with_metadata + (array) ($metadata['with_metadata'] ?? []);
        $class_storage->custom_metadata[__NAMESPACE__] = $metadata;
    }

    #[\Override]
    public static function afterStatementAnalysis(AfterClassLikeAnalysisEvent $event)
    {
        $class_node = $event->getStmt();
        $class_storage = $event->getClasslikeStorage();
        $codebase = $event->getCodebase();
        $statements_source = $event->getStatementsSource();
        $aliases = $statements_source->getAliases();

        if (!$codebase->classExtends($class_storage->name, 'PHPUnit\Framework\TestCase')) {
            return null;
        }

        // This should always pass, we're calling it for the side-effect of adding self-reference
        // in order to
        // 1. Inform Psalm that class is used
        // 2. Make Psalm analyze unused methods
        //
        // Marking class as used is required to get more detailed dead-code analysis (like unused
        // methods). If we instead just suppress UnusedClass, unused methods are not analyzed.
        if (!$codebase->classOrInterfaceExists($class_storage->name, $class_storage->location)) {
            return null;
        }

        $class_location = new CodeLocation($statements_source, $class_node);
        self::reportMalformedTags(
            $class_node,
            $class_location,
            Suppressions::of($class_location, [], $class_storage, $statements_source),
        );

        // PHPUnit merges the class docblocks of the traits used directly by the test case, not of nested ones
        foreach ($class_storage->used_traits as $trait_name) {
            $trait_storage = $codebase->classlike_storage_provider->get($trait_name);
            if (!$trait_storage->location) {
                continue;
            }

            $trait_location = $trait_storage->stmt_location ?? $trait_storage->location;
            self::reportMalformedTags(
                $codebase->classlikes->getTraitNode($trait_name),
                $trait_location,
                Suppressions::of(
                    $trait_location,
                    $trait_storage->suppressed_issues,
                    $class_storage,
                    $statements_source,
                ),
            );
        }

        $methods_with_metadata = [];
        foreach ($class_storage->declaring_method_ids as $method_name_lc => $declaring_method_id) {
            $declaring_method_class = $declaring_method_id->fq_class_name;
            $declaring_method_name = $declaring_method_id->method_name;
            if (!\array_key_exists($declaring_method_class, $methods_with_metadata)) {
                $methods_with_metadata[$declaring_method_class] = self::methodsWithMetadata(
                    $codebase->classlike_storage_provider->get($declaring_method_class),
                );
            }
            $with_metadata = $methods_with_metadata[$declaring_method_class];

            // PHPUnit runs the methods the test case names test*, a trait alias included. Of the others it only reads
            // the metadata of their declaration.
            if (
                $with_metadata !== null
                && !isset($with_metadata[$declaring_method_name])
                && !\str_starts_with($method_name_lc, 'test')
            ) {
                continue;
            }

            $method_storage = $codebase->methods->getStorage($declaring_method_id);
            $declaring_class_storage = $codebase->classlike_storage_provider->get($declaring_method_class);
            if (!$method_storage->location) {
                continue;
            }

            // The class declaring an inherited test does not see the providers its descendants implement
            if (!$declaring_class_storage->is_trait && $declaring_class_storage->name !== $class_storage->name) {
                if (self::isPublicMethod($codebase, $class_storage, $method_storage, $method_name_lc)) {
                    self::checkInheritedTestProviders(
                        $codebase,
                        $statements_source,
                        $class_storage,
                        $method_name_lc,
                        $method_storage,
                    );
                }
                continue;
            }

            $declaring_class_node = $declaring_class_storage->is_trait
                ? $codebase->classlikes->getTraitNode($declaring_class_storage->name)
                : $class_node;

            $stmt_method = $declaring_class_node->getMethod($declaring_method_name);

            if (!$stmt_method) {
                continue;
            }

            // Use the declaring class's aliases so trait-declared attributes resolve via the trait's imports.
            $method_aliases = $declaring_class_storage->aliases ?? $aliases;
            $specials = self::getSpecials($stmt_method, $method_aliases);

            $test_suppressions = Suppressions::of(
                $method_storage->location,
                $method_storage->suppressed_issues + $declaring_class_storage->suppressed_issues,
                $class_storage,
                $statements_source,
            );

            self::reportMalformedTags($stmt_method, $method_storage->location, $test_suppressions);

            $is_test = (0 === strpos($method_name_lc, 'test') || isset($specials['test']))
                && self::isPublicMethod($codebase, $class_storage, $method_storage, $method_name_lc);
            if ($is_test || self::isHook($specials, $method_storage)) {
                $codebase->methodExists(
                    (string) $declaring_method_id,
                    calling_method_id: 'PHPUnit\Framework\TestSuite::run',
                );
            }

            if (!$is_test) {
                continue;
            }

            $providers = self::getDataProviders($stmt_method, $method_aliases, $aliases, $class_storage);
            $closure_providers = self::getClosureProviders($stmt_method, $method_aliases);
            // PHPUnit ignores #[TestWith] next to any data provider
            $test_with = self::countProviderAttributes($stmt_method, $method_aliases) === 0
                ? self::getTestWithDatasets($codebase, $stmt_method, $method_aliases, $method_storage)
                : [];
            if ($providers === [] && $closure_providers === [] && $test_with === []) {
                continue;
            }

            $method_name = $codebase->getCasedMethodId($class_storage->name . '::' . $method_name_lc);

            $dependency_values = self::countDependencyValues(
                $codebase,
                $stmt_method,
                $method_aliases,
                $class_storage,
            );
            $appends_dependency_value = self::appendsDependencyValue(
                $codebase,
                $class_node,
                $class_storage,
                $stmt_method,
                $method_aliases,
            );

            /**
             * @var list<array{
             *     name: string,
             *     type: Type\Union,
             *     location: CodeLocation,
             *     return_type_location: CodeLocation,
             *     return_type_suppressions: array<array-key, string>,
             *     hint: string,
             *     validates_count: bool
             * }> $provided_types
             */
            $provided_types = [];
            /** @var list<array{int, string, CodeLocation}> $empty_providers line, name and location */
            $empty_providers = [];
            foreach ($providers as $provider) {
                $provider_docblock_location = $method_storage->location->setCommentLine($provider['line']);

                if ($provider['class'] !== null) {
                    $fq_class_name = $provider['class'];

                    if (!$codebase->classOrInterfaceExists($fq_class_name, $provider_docblock_location)) {
                        // Psalm reports the missing class of an attribute argument itself
                        if (!$provider['external']) {
                            IssueBuffer::accepts(new Issue\UndefinedClass(
                                'Class ' . $fq_class_name . ' does not exist',
                                $provider_docblock_location,
                                $fq_class_name,
                            ), $test_suppressions);
                        }
                        continue;
                    }
                    $apparent_provider_method_name = $fq_class_name . '::' . $provider['method'];
                } else {
                    $apparent_provider_method_name = $class_storage->name . '::' . $provider['method'];
                }

                // getDeclaringMethodId() would truncate "Class::A::b" to "Class::A", so never look such a name up
                $provider_method_id = \str_contains($provider['method'], '::')
                    ? null
                    : $codebase->getDeclaringMethodId($apparent_provider_method_name);

                if (null === $provider_method_id) {
                    IssueBuffer::accepts(new Issue\UndefinedMethod(
                        'Provider method ' . $apparent_provider_method_name . ' is not defined',
                        $provider_docblock_location,
                        $apparent_provider_method_name,
                    ), $test_suppressions);
                    continue;
                }

                // methodExists also can mark methods as used (weird, but handy)
                $provider_method_exists = $codebase->methodExists(
                    $provider_method_id,
                    calling_method_id: (string) $declaring_method_id,
                    code_location: $provider_docblock_location,
                );

                if (!$provider_method_exists) {
                    IssueBuffer::accepts(new Issue\UndefinedMethod(
                        'Provider method ' . $apparent_provider_method_name . ' is not defined',
                        $provider_docblock_location,
                        $apparent_provider_method_name,
                    ), $test_suppressions);
                    continue;
                }

                $provider_id = MethodIdentifier::wrap($provider_method_id);
                $provider_method_storage = $codebase->methods->getStorage($provider_id);
                $provider_class_storage = $codebase->classlike_storage_provider->get($provider_id->fq_class_name);

                // Abstract providers are checked on the concrete classes implementing them
                if (!$provider_method_storage->abstract) {
                    self::reportInvalidProviderSignature(
                        $codebase,
                        $provider_id,
                        $apparent_provider_method_name,
                        $provider_docblock_location,
                        $test_suppressions,
                    );

                    // Providers declared elsewhere are not read
                    $provider_node = $provider_id->fq_class_name === $class_storage->name
                        ? $class_node->getMethod($provider_id->method_name)
                        : null;
                    if ($provider_node !== null) {
                        self::reportPositionalAfterNamed(
                            $statements_source,
                            $provider_node->stmts ?? [],
                            'a dataset provided by ' . $provider_method_id . '()',
                            $test_suppressions,
                        );
                    }
                }

                $provider_return_type = $codebase->getMethodReturnType($provider_method_id, $_);

                if (!$provider_return_type) {
                    continue;
                }

                $provider_hint = '';
                $provider_types = [$provider_return_type];
                // A trait method is analysed with each class using it, other methods only with their own class
                $provider_analysed_here = $provider_class_storage->is_trait
                    ? isset($class_storage->used_traits[\strtolower($provider_class_storage->name)])
                    : $provider_class_storage->name === $class_storage->name;
                $inferred_types = $provider_analysed_here
                    ? ProviderReturnTypeHandler::inferredTypes($provider_method_storage)
                    : null;
                // Of a provider with a @return type they are only kept when empty, as its datasets never exist
                if ($inferred_types !== null) {
                    $provider_types = $inferred_types;
                } elseif (ProviderReturnTypeHandler::hasNativeReturnTypeOnly($provider_method_storage)) {
                    $provider_hint = '; add a @return type to ' . $provider_method_id . '()';
                }
                if (ProviderReturnTypeHandler::isEmpty($provider_types)) {
                    $empty_providers[] = [$provider['line'], $provider_method_id . '()', $provider_docblock_location];
                }

                $provider_return_type_location = $codebase->getMethodReturnTypeLocation($provider_method_id);
                assert(null !== $provider_return_type_location);
                $return_type_suppressions = Suppressions::of(
                    $provider_return_type_location,
                    $provider_method_storage->suppressed_issues + $provider_class_storage->suppressed_issues,
                    $class_storage,
                    $statements_source,
                );

                foreach ($provider_types as $provider_type) {
                    $provided_types[] = [
                        'name' => $provider_method_id . '()',
                        'type' => self::expandForMethod(
                            $codebase,
                            $provider_type,
                            $apparent_provider_method_name,
                            $provider['class'] ?? $class_storage->name,
                        ),
                        'location' => $provider_docblock_location,
                        'return_type_location' => $provider_return_type_location,
                        'return_type_suppressions' => $return_type_suppressions,
                        'hint' => $provider_hint,
                        'validates_count' => $provider['validates_count'],
                    ];
                }
            }

            foreach ($closure_providers as $closure) {
                // A closure of a trait lives in another file than the one analysed
                if (!$declaring_class_storage->is_trait) {
                    self::reportPositionalAfterNamed(
                        $statements_source,
                        $closure['statements'],
                        'a dataset provided by #[DataProviderClosure]',
                        $test_suppressions,
                    );
                }

                $closure_return_type = DatasetTypeHandler::dataType($method_storage, $closure['position']);
                if ($closure_return_type === null) {
                    continue;
                }

                $closure_location = $method_storage->location->setCommentLine($closure['line']);
                $provided_types[] = [
                    'name' => '#[DataProviderClosure]',
                    'type' => $closure_return_type,
                    'location' => $closure_location,
                    'return_type_location' => $closure_location,
                    'return_type_suppressions' => $test_suppressions,
                    'hint' => '',
                    'validates_count' => $closure['validates_count'],
                ];
                if ($closure_return_type->isEmptyArray()) {
                    $empty_providers[] = [$closure['line'], '#[DataProviderClosure]', $closure_location];
                }
            }

            // PHPUnit errors only when no provider of the test has a dataset. An abstract test case doesn't run,
            // and its subclasses may override the provider.
            if (
                $empty_providers !== []
                && \count($empty_providers) === \max(
                    \count($providers),
                    self::countProviderAttributes($stmt_method, $method_aliases),
                )
                && !\in_array(true, \array_column($providers, 'skips_when_empty'), true)
                && !$class_storage->abstract
            ) {
                [, $provider_name, $location] = \min($empty_providers);
                IssueBuffer::accepts(new InvalidDataProvider(
                    $provider_name . ' provides no datasets for ' . $method_name,
                    $location,
                ), $test_suppressions);
            }

            foreach ($test_with as $dataset) {
                $dataset_location = $method_storage->location->setCommentLine($dataset['line']);
                if (self::hasPositionalAfterNamed($dataset['type'])) {
                    IssueBuffer::accepts(new Issue\InvalidNamedArgument(
                        'Cannot use positional argument after named argument in the dataset of ' . $dataset['name'],
                        $dataset_location,
                    ), $test_suppressions);
                }

                $provided_types[] = [
                    'name' => $dataset['name'],
                    // checked as a provider of this one dataset
                    'type' => new Type\Union([Type\Atomic\TKeyedArray::make([$dataset['type']], is_list: true)]),
                    'location' => $dataset_location,
                    'return_type_location' => $dataset_location,
                    'return_type_suppressions' => $test_suppressions,
                    'hint' => '',
                    'validates_count' => true,
                ];
            }

            $params = self::expandParams(
                $codebase,
                $method_storage->params,
                $class_storage->name,
                $class_storage->name . '::' . $method_name_lc,
            );
            $last_param = \array_slice($params, -1)[0] ?? null;
            $is_variadic = $last_param !== null && $last_param->is_variadic;

            foreach ($provided_types as $provided) {
                $provider_name = $provided['name'];
                $provider_return_type = $provided['type'];
                $provider_docblock_location = $provided['location'];
                $provider_return_type_location = $provided['return_type_location'];
                $return_type_suppressions = $provided['return_type_suppressions'];
                $provider_hint = $provided['hint'];
                $provider_return_type_string = $provider_return_type->getId();

                $expected_provider_return_type = new Type\Atomic\TIterable([
                    Type::getArrayKey(),
                    Type::getArray(),
                ]);

                $non_null_provider_return_types = [];
                foreach (self::getAtomics($provider_return_type) as $type) {
                    // PHPUnit allows returning null from providers and treats it as an empty set
                    // resulting in the test being skipped
                    if ($type instanceof TNull) {
                        continue;
                    }

                    if (!$type->isIterable($codebase)) {
                        IssueBuffer::accepts(new Issue\InvalidReturnType(
                            'Providers must return ' . $expected_provider_return_type->getId()
                            . ', ' . $provider_return_type_string . ' provided',
                            $provider_return_type_location,
                        ), $return_type_suppressions);
                        continue 2;
                    }
                    $non_null_provider_return_types[] = $type;
                }

                if ([] === $non_null_provider_return_types) {
                    IssueBuffer::accepts(new Issue\InvalidReturnType(
                        'Providers must return ' . $expected_provider_return_type->getId()
                        . ', ' . $provider_return_type_string . ' provided',
                        $provider_return_type_location,
                    ), $return_type_suppressions);
                    continue;
                }

                // unionize iterable so that instead of array<int,string>|Traversable<object|int>
                // we get iterable<int|object,string|int>
                //
                // TODO: this may get implemented in a future Psalm version, remove it then
                $provider_return_type = self::unionizeIterables(
                    $codebase,
                    new Type\Union($non_null_provider_return_types),
                );

                // A single-argument iterable such as iterable<V> has a mixed key, and PHPUnit rejects keys
                // that are not int|string at runtime.
                $provider_key_type_is_compatible = $provider_return_type->type_params[0]->isMixed()
                    || $codebase->isTypeContainedByType(
                        $provider_return_type->type_params[0],
                        $expected_provider_return_type->type_params[0],
                    );

                if (!$provider_key_type_is_compatible) {
                    // XXX: isn't array key allowed by the $expected_provider_return_type ?
                    $provider_key_type_is_uncertain
                        = $provider_return_type->type_params[0]->hasMixed()
                        || $provider_return_type->type_params[0]->hasArrayKey();

                    if ($provider_key_type_is_uncertain) {
                        IssueBuffer::accepts(new Issue\MixedReturnStatement(
                            'Providers must return ' . $expected_provider_return_type->getId()
                            . ', possibly different ' . $provider_return_type_string . ' provided' . $provider_hint,
                            $provider_return_type_location,
                        ), $return_type_suppressions);
                    } else {
                        IssueBuffer::accepts(new Issue\InvalidReturnType(
                            'Providers must return ' . $expected_provider_return_type->getId()
                            . ', ' . $provider_return_type_string . ' provided',
                            $provider_return_type_location,
                        ), $return_type_suppressions);
                    }
                    continue;
                }

                $provider_value_type_is_compatible = $codebase->isTypeContainedByType(
                    $provider_return_type->type_params[1],
                    $expected_provider_return_type->type_params[1],
                );

                if (!$provider_value_type_is_compatible) {
                    if ($provider_return_type->type_params[1]->hasMixed()) {
                        IssueBuffer::accepts(new Issue\MixedReturnStatement(
                            'Providers must return ' . $expected_provider_return_type->getId()
                            . ', possibly different ' . $provider_return_type_string . ' provided' . $provider_hint,
                            $provider_return_type_location,
                        ), $return_type_suppressions);
                    } else {
                        IssueBuffer::accepts(new Issue\InvalidReturnType(
                            'Providers must return ' . $expected_provider_return_type->getId()
                            . ', ' . $provider_return_type_string . ' provided',
                            $provider_return_type_location,
                        ), $return_type_suppressions);
                    }
                    continue;
                }

                // An empty array has no datasets to check
                if ($provider_return_type->type_params[1]->isNever()) {
                    continue;
                }

                $checkParam
                = static function (
                    Type\Union $potential_argument_type,
                    Type\Union $param_type,
                    bool $is_optional,
                    int $param_offset,
                    ?string $param_name = null,
                    ?TemplateResult $inferred = null,
                ) use (
                    $codebase,
                    $method_name,
                    $provider_name,
                    $provider_return_type_string,
                    $provider_docblock_location,
                    $test_suppressions,
                    $method_storage
                ): void {
                    $param_type = TemplateInference::resolve(
                        $codebase,
                        $method_storage,
                        $param_type,
                        $potential_argument_type,
                        $inferred,
                    );
                    $subject = 'Argument ' . ($param_offset + 1)
                        . ($param_name === null ? '' : ' ($' . $param_name . ')')
                        . ' of ' . $method_name;
                    $by = ' by ' . $provider_name . ':(' . $provider_return_type_string . ')';
                    if ($is_optional) {
                        $param_type = $param_type->setPossiblyUndefined(true);
                    }
                    $param_id = $param_type->getId();
                    $argument_id = $potential_argument_type->getId();

                    $comparison = new TypeComparisonResult();
                    $contained = UnionTypeComparator::isContainedBy(
                        $codebase,
                        $potential_argument_type,
                        $param_type,
                        union_comparison_result: $comparison,
                    );
                    if (!$contained && !$comparison->type_coerced) {
                        // Like core, null and false are reported on their own, so they don't keep the rest from
                        // being a coercion
                        $rest_comparison = new TypeComparisonResult();
                        UnionTypeComparator::isContainedBy(
                            $codebase,
                            $potential_argument_type,
                            $param_type,
                            true,
                            !isset($param_type->getAtomicTypes()['true']),
                            $rest_comparison,
                        );
                        if ($rest_comparison->type_coerced) {
                            $comparison = $rest_comparison;
                        }
                    }

                    if ($contained) {
                        // ok
                    } elseif (
                        $potential_argument_type->hasMixed()
                        && (!$potential_argument_type->possibly_undefined || $is_optional)
                    ) {
                        // A possibly undefined value for a required parameter is an InvalidArgument below
                        IssueBuffer::accepts(new Issue\MixedArgument(
                            $subject . ' cannot be ' . $argument_id . ', expecting ' . $param_id . ' provided' . $by,
                            $provider_docblock_location,
                        ), $test_suppressions);
                    } elseif ($comparison->type_coerced) {
                        $message = $subject . ' expects ' . $param_id . ', but parent type ' . $argument_id
                            . ' provided' . $by;
                        IssueBuffer::accepts(
                            $comparison->type_coerced_from_mixed
                                ? new Issue\MixedArgumentTypeCoercion($message, $provider_docblock_location)
                                : new Issue\ArgumentTypeCoercion($message, $provider_docblock_location),
                            $test_suppressions,
                        );
                        // Core reports these separately from the coercion, so they must not be hidden by it
                        if ($potential_argument_type->isNullable() && !$param_type->isNullable()) {
                            IssueBuffer::accepts(new Issue\PossiblyNullArgument(
                                $subject . ' cannot be null, possibly null value provided' . $by,
                                $provider_docblock_location,
                            ), $test_suppressions);
                        }
                        if (
                            $potential_argument_type->isFalsable()
                            && !$param_type->isFalsable()
                            && !$param_type->hasBool()
                            && !$param_type->hasScalar()
                        ) {
                            IssueBuffer::accepts(new Issue\PossiblyFalseArgument(
                                $subject . ' cannot be false, possibly ' . $param_id . ' value expected' . $by,
                                $provider_docblock_location,
                            ), $test_suppressions);
                        }
                    } elseif ($codebase->canTypeBeContainedByType($potential_argument_type, $param_type)) {
                        IssueBuffer::accepts(new Issue\PossiblyInvalidArgument(
                            $subject . ' expects ' . $param_id . ', ' . $argument_id . ' provided' . $by,
                            $provider_docblock_location,
                        ), $test_suppressions);
                    } elseif ($potential_argument_type->possibly_undefined && !$is_optional) {
                        IssueBuffer::accepts(new Issue\InvalidArgument(
                            $subject . ' is not optional, but possibly undefined ' . $argument_id . ' provided' . $by,
                            $provider_docblock_location,
                        ), $test_suppressions);
                    } else {
                        IssueBuffer::accepts(new Issue\InvalidArgument(
                            $subject . ' expects ' . $param_id . ', ' . $argument_id . ' provided' . $by,
                            $provider_docblock_location,
                        ), $test_suppressions);
                    }
                };

                // The dataset values are passed together: the templates are inferred from all of them, as in a call
                /**
                 * @param list<array{Type\Union, Type\Union, bool, int, ?string}> $checks
                 */
                $checkAll = static function (array $checks) use ($checkParam, $codebase, $method_storage): void {
                    $inferred = TemplateInference::infer(
                        $codebase,
                        $method_storage,
                        array_map(static fn(array $check): array => [$check[1], $check[0]], $checks),
                    );
                    foreach ($checks as [$argument_type, $param_type, $is_optional, $param_offset, $param_name]) {
                        $checkParam($argument_type, $param_type, $is_optional, $param_offset, $param_name, $inferred);
                    }
                };

                /** @var Type\Atomic\TArray|Type\Atomic\TKeyedArray $dataset_type */
                $dataset_type = self::getAtomics($provider_return_type->type_params[1])['array'];

                if ($dataset_type instanceof Type\Atomic\TArray && $dataset_type->isEmptyArray()) {
                    if (($method_storage->required_param_count ?? 0) > $dependency_values) {
                        IssueBuffer::accepts(new Issue\TooFewArguments(
                            'Too few arguments for ' . $method_name . ' - expecting at least 1, but saw 0 provided by '
                            . $provider_name . ':(' . $provider_return_type_string . ')',
                            $provider_docblock_location,
                            $method_name,
                        ), $test_suppressions);
                    }
                    continue;
                }

                // PHPUnit counts the values of the dataset, before those of depended-upon tests are appended.
                // A required string key without a parameter is already an InvalidNamedArgument.
                if (
                    $provided['validates_count']
                    && !$is_variadic
                    && $dataset_type instanceof Type\Atomic\TKeyedArray
                    && $dataset_type->getMinCount() > \count($params)
                    && !self::hasStringKeys($dataset_type, required_only: true)
                    && PhpUnitVersion::reportsTooManyDatasetValues()
                ) {
                    IssueBuffer::accepts(new Issue\TooManyArguments(
                        'Too many arguments for ' . $method_name . ' - expecting ' . \count($params)
                        . ' but saw ' . $dataset_type->getMinCount() . ' provided by ' . $provider_name
                        . ':(' . $provider_return_type_string . ')',
                        $provider_docblock_location,
                        $method_name,
                    ), $test_suppressions);
                }

                if ($dataset_type instanceof Type\Atomic\TArray) {
                    // The dataset length is unknown, so assume the trailing params receive the return values
                    // of depended-upon tests, unless a variadic param could consume them.
                    $provider_params = \array_slice(
                        $params,
                        0,
                        $is_variadic ? null : \max(0, \count($params) - $dependency_values),
                    );
                    // check that all of the required (?) params accept value type
                    $potential_argument_type = $dataset_type->type_params[1];
                    foreach ($provider_params as $param_offset => $param) {
                        if (!$param->type) {
                            continue;
                        }
                        $checkParam($potential_argument_type, $param->type, $param->is_optional, $param_offset);
                    }
                } elseif (self::hasStringKeys($dataset_type)) {
                    $provided_by = $provider_name . ':(' . $provider_return_type_string . ')';
                    $binding = DatasetBinding::bind($dataset_type, $params, $codebase, $method_storage);

                    $checks = [];
                    foreach ($binding->arguments as $argument) {
                        $checks[] = [
                            $argument->type,
                            $argument->param_type,
                            $argument->is_optional,
                            $argument->position,
                            $argument->name,
                        ];
                    }
                    $checkAll($checks);

                    foreach ($binding->unknown as $name) {
                        IssueBuffer::accepts(new Issue\InvalidNamedArgument(
                            'Parameter $' . $name . ' does not exist on ' . $method_name
                            . ', provided by ' . $provided_by,
                            $provider_docblock_location,
                            $method_name,
                        ), $test_suppressions);
                    }

                    foreach ($binding->duplicate as $name) {
                        IssueBuffer::accepts(new Issue\InvalidNamedArgument(
                            'Parameter $' . $name . ' has already been used in ' . $method_name
                            . ', provided by ' . $provided_by,
                            $provider_docblock_location,
                            $method_name,
                        ), $test_suppressions);
                    }

                    if ($appends_dependency_value && self::hasStringKeys($dataset_type, required_only: true)) {
                        IssueBuffer::accepts(new Issue\InvalidNamedArgument(
                            'Cannot use positional argument after named argument in ' . $method_name
                            . ': PHPUnit appends the return value of a depended-upon test to dataset ' . $provided_by,
                            $provider_docblock_location,
                            $method_name,
                        ), $test_suppressions);

                        continue;
                    }

                    // the return values of depended-upon tests fill the first parameters the dataset leaves open
                    $missing = \array_slice($binding->missing, $dependency_values);
                    if ($missing !== []) {
                        IssueBuffer::accepts(new Issue\TooFewArguments(
                            'Too few arguments for ' . $method_name . ' - parameter $' . $missing[0]
                            . ' is not provided by ' . $provided_by,
                            $provider_docblock_location,
                            $method_name,
                        ), $test_suppressions);
                    }
                } else { // TKeyedArray
                    // iterate over all params checking if corresponding value type is acceptable
                    // let's hope properties are sorted in array order
                    $potential_argument_types = \array_values($dataset_type->properties);

                    // An open list supplies any number of further positions. A `mixed` tail only tells the
                    // arity: nothing is known about its values, so they are not checked.
                    $list_tail = $dataset_type->is_list ? $dataset_type->fallback_params[1] ?? null : null;
                    $typed_tail = $list_tail !== null && !$list_tail->hasMixed() ? $list_tail : null;

                    // PHPUnit appends the return values of depended-upon tests right after the dataset, so the
                    // dataset certainly supplies only the positions that the required params need beyond them.
                    // A trailing variadic param could consume them as well.
                    $tail_checked_until = \count($params);
                    if ($dependency_values > 0 && !$is_variadic) {
                        $tail_checked_until = ($method_storage->required_param_count ?? $tail_checked_until)
                            - $dependency_values;
                    }

                    $checks = [];
                    foreach ($params as $param_offset => $param) {
                        $potential_argument_type = $potential_argument_types[$param_offset] ?? null;
                        if ($potential_argument_type === null && $list_tail !== null) {
                            if ($param->is_variadic) {
                                $potential_argument_type = $list_tail;
                            } elseif ($typed_tail !== null && $param_offset < $tail_checked_until) {
                                $potential_argument_type = $typed_tail;
                            } else {
                                continue;
                            }
                        }

                        if ($potential_argument_type === null) {
                            // variadics are never required
                            // and they always come last
                            if ($param->is_variadic) {
                                break;
                            }
                            // reached default params, so it's fine, but let's continue
                            // because MisplacedRequiredParam could be suppressed
                            if ($param->is_optional) {
                                continue;
                            }
                            // the return values of depended-upon tests follow the provider values
                            if ($param_offset < $dataset_type->getMinCount() + $dependency_values) {
                                continue;
                            }

                            IssueBuffer::accepts(new Issue\TooFewArguments(
                                'Too few arguments for ' . $method_name
                                . ' - expecting at least ' . ($param_offset + 1 - $dependency_values)
                                . ', but saw ' . $dataset_type->getMinCount()
                                . ' provided by ' . $provider_name
                                . ':(' . $provider_return_type_string . ')',
                                $provider_docblock_location,
                                $method_name,
                            ), $test_suppressions);
                            break;
                        }

                        $param_type = $param->type === null ? Type::getMixed() : $param->type;
                        if ($param->is_variadic) {
                            $param_types = self::getAtomics($param_type);
                            $variadic_param_type = new Type\Union(\array_values($param_types));

                            // check remaining argument types
                            for (; $param_offset < \count($potential_argument_types); $param_offset++) {
                                $checks[] = [
                                    $potential_argument_types[$param_offset],
                                    $variadic_param_type,
                                    true,
                                    $param_offset,
                                    null,
                                ];
                            }
                            if ($typed_tail !== null) {
                                $checks[] = [$typed_tail, $variadic_param_type, true, $param_offset, null];
                            }
                            break;
                        }

                        $checks[] = [$potential_argument_type, $param_type, $param->is_optional, $param_offset, null];
                    }
                    $checkAll($checks);
                }
            }
        }
    }

    /**
     * `self` is the class the method appears in (the class importing a trait's method), `static` the analysed one.
     *
     * @internal
     */
    public static function expandForMethod(
        Codebase $codebase,
        Type\Union $type,
        string $apparent_method_name,
        string $static_class,
    ): Type\Union {
        $appearing_id = $codebase->getAppearingMethodId($apparent_method_name);
        $self_class = $appearing_id === null ? $static_class : MethodIdentifier::wrap($appearing_id)->fq_class_name;

        return TypeExpander::expandUnion(
            $codebase,
            $type,
            $self_class,
            $static_class,
            $codebase->classlike_storage_provider->get($self_class)->parent_class,
        );
    }

    /**
     * @param list<FunctionLikeParameter> $params
     * @return list<FunctionLikeParameter>
     */
    private static function expandParams(
        Codebase $codebase,
        array $params,
        string $static_class,
        string $apparent_method_name,
    ): array {
        foreach ($params as $offset => $param) {
            if ($param->type !== null) {
                $params[$offset] = $param->setType(
                    self::expandForMethod($codebase, $param->type, $apparent_method_name, $static_class),
                );
            }
        }

        return $params;
    }

    /**
     * Checks the providers of a test inherited from an ancestor that the class implements or overrides itself.
     *
     * @param lowercase-string $test_name_lc
     */
    private static function checkInheritedTestProviders(
        Codebase $codebase,
        StatementsSource $statements_source,
        ClassLikeStorage $class_storage,
        string $test_name_lc,
        MethodStorage $test_storage,
    ): void {
        $metadata = $test_storage->custom_metadata[DataProviderNarrowingHandler::METADATA_KEY] ?? null;
        if (
            $class_storage->parent_class === null
            || !is_array($metadata)
            || !((bool) $metadata['test'] || \str_starts_with($test_name_lc, 'test'))
        ) {
            return;
        }

        /** @var list<array{string, string}> $providers */
        $providers = $metadata['providers'];
        foreach ($providers as [$provider_class, $provider_name]) {
            if ($provider_class !== '' || \str_contains($provider_name, '::')) {
                continue;
            }

            // The parent already checked the provider it resolves
            $provider_method_id = $codebase->getDeclaringMethodId($class_storage->name . '::' . $provider_name);
            if (
                $provider_method_id === null
                || $provider_method_id === $codebase->getDeclaringMethodId(
                    $class_storage->parent_class . '::' . $provider_name,
                )
            ) {
                continue;
            }

            $provider_id = MethodIdentifier::wrap($provider_method_id);
            $provider_storage = $codebase->methods->getStorage($provider_id);
            if ($provider_storage->abstract || $provider_storage->location === null) {
                continue;
            }

            self::reportInvalidProviderSignature(
                $codebase,
                $provider_id,
                $class_storage->name . '::' . $provider_name,
                $provider_storage->location,
                Suppressions::of(
                    $provider_storage->location,
                    $provider_storage->suppressed_issues
                        + $codebase->classlike_storage_provider->get($provider_id->fq_class_name)->suppressed_issues,
                    $class_storage,
                    $statements_source,
                ),
            );
        }
    }

    /** @param array<array-key, string> $suppressed_issues */
    private static function reportInvalidProviderSignature(
        Codebase $codebase,
        MethodIdentifier $provider_id,
        string $apparent_provider_method_name,
        CodeLocation $location,
        array $suppressed_issues,
    ): void {
        $provider_method_storage = $codebase->methods->getStorage($provider_id);
        $provider_visibility = $provider_method_storage->visibility;
        $appearing_provider_id = $codebase->methods->getAppearingMethodId(
            MethodIdentifier::wrap($apparent_provider_method_name),
        );
        if (null !== $appearing_provider_id) {
            $provider_visibility = $codebase->classlike_storage_provider
                ->get($appearing_provider_id->fq_class_name)
                ->trait_visibility_map[$appearing_provider_id->method_name]
                ?? $provider_visibility;
        }

        $missing = \array_keys(\array_filter([
            'public' => ClassLikeAnalyzer::VISIBILITY_PUBLIC !== $provider_visibility,
            'static' => !$provider_method_storage->is_static,
        ]));
        // One edit adds both modifiers, in the file of the provider
        $fix = $missing === [] ? null : DataProviderFix::of($provider_id, $provider_method_storage, $codebase);
        foreach ($missing as $modifier) {
            $message = 'Data provider method ' . $apparent_provider_method_name . ' must be ' . $modifier;
            $issue = new InvalidDataProvider($message, $location);
            if ($fix !== null && $codebase->shouldFixIssue($issue, $suppressed_issues)) {
                FileManipulationBuffer::add($provider_method_storage->stmt_location->file_path ?? '', [$fix]);
            } else {
                IssueBuffer::accepts($issue, $suppressed_issues, $fix !== null);
            }
        }
    }

    /**
     * PHPUnit passes string dataset keys as named arguments, and PHP rejects a positional argument after them.
     * Only literal datasets are read: Psalm's array shapes do not keep the key order.
     *
     * @param array<array-key, Node\Stmt> $statements the body of a provider method or closure
     * @param array<array-key, string> $suppressed_issues
     */
    private static function reportPositionalAfterNamed(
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
    private static function hasPositionalAfterNamed(Type\Union $dataset): bool
    {
        $shape = \count($dataset->getAtomicTypes()) === 1 ? $dataset->getSingleAtomic() : null;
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

    /** @psalm-pure */
    public static function hasStringKeys(Type\Atomic\TKeyedArray $dataset_type, bool $required_only = false): bool
    {
        foreach ($dataset_type->properties as $key => $type) {
            if (\is_string($key) && !($required_only && $type->possibly_undefined)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return non-empty-array<string,Type\Atomic>
     *
     * @psalm-pure
     */
    private static function getAtomics(Type\Union $union): array
    {
        return $union->getAtomicTypes();
    }

    public static function unionizeIterables(Codebase $codebase, Type\Union $iterables): Type\Atomic\TIterable
    {
        /** @var Type\Union[] $key_types */
        $key_types = [];

        /** @var Type\Union[] $value_types */
        $value_types = [];

        foreach (self::getAtomics($iterables) as $type) {
            if (!$type->isIterable($codebase)) {
                throw new \RuntimeException('should be iterable');
            }

            if ($type instanceof Type\Atomic\TArray) {
                $key_types[] = $type->type_params[0] ?? Type::getMixed();
                $value_types[] = $type->type_params[1] ?? Type::getMixed();
            } elseif ($type instanceof Type\Atomic\TKeyedArray) {
                $key_types[] = $type->getGenericKeyType();
                $value_types[] = $type->getGenericValueType();
            } elseif ($type instanceof Type\Atomic\TNamedObject || $type instanceof Type\Atomic\TIterable) {
                [$key_types[], $value_types[]] = $codebase->getKeyValueParamsForTraversableObject($type);
            } else {
                throw new \RuntimeException('unexpected type');
            }
        }

        /** @psalm-external-mutation-free */
        $combine = static function (?Type\Union $a, Type\Union $b) use ($codebase): Type\Union {
            return $a ? Type::combineUnionTypes($a, $b, $codebase) : $b;
        };

        return new Type\Atomic\TIterable([
            array_reduce($key_types, $combine),
            array_reduce($value_types, $combine),
        ]);
    }


    /** @return array<lowercase-string, true> */
    private static function getBeforeMethods(ClassLikeStorage $storage, ClassLike $stmt, Aliases $aliases): array
    {
        $before = [];
        $seen = [];
        // Only the first method of a duplicated name counts, as for ClassLike::getMethod()
        foreach ($stmt->getMethods() as $stmt_method) {
            $method = $stmt_method->name->toLowerString();
            if (isset($seen[$method]) || !isset($storage->methods[$method])) {
                continue;
            }

            $seen[$method] = true;
            if (self::isBeforeInitializer($stmt_method, $aliases)) {
                $before[$method] = true;
            }
        }

        return $before;
    }

    private static function isBeforeInitializer(ClassMethod $method, Aliases $aliases): bool
    {
        return isset(self::docblockSpecials($method, $aliases)['before'])
            || self::attributeValue($method, $aliases, Before::class) !== null;
    }

    /**
     * The docblock metadata PHPUnit reads: none on PHPUnit 12, and, like PHPUnit's ParserChain, none on a method
     * that has any PHPUnit attribute.
     *
     * @return array<string, list<array{int, string}>> Each entry is [file line, value]
     */
    private static function docblockSpecials(ClassMethod $method, Aliases $aliases): array
    {
        return PhpUnitVersion::ignoresDocblockMetadata() || self::hasPhpUnitAttribute($method, $aliases)
            ? []
            : DocblockSpecials::of($method);
    }

    /** @return array<string, list<array{int, string}>> Each entry is [file line, value] */
    private static function getSpecials(ClassMethod $method, Aliases $aliases): array
    {
        return \array_merge(
            self::docblockSpecials($method, $aliases),
            self::getAttributeSpecials($method, $aliases),
        );
    }

    /**
     * @template T of object
     * @param class-string<T> $attributeClass
     * @return list<array{int, string}>|null
     */
    private static function attributeValue(ClassMethod $method, Aliases $aliases, string $attributeClass): ?array
    {
        $onlyStringLiteralExpressions = static fn(Attribute $attribute): array => \array_map(
            static fn(String_ $string): array => [$string->getStartLine(), $string->value],
            \array_filter(
                \array_column($attribute->args, 'value'),
                // For our purposes, we only care about string literals: everything else is currently out of scope.
                // If you need more complex expressions supported, add a constant expression evaluator here.
                static fn(Expr $expression): bool => $expression instanceof String_,
            ),
        );
        $attributesInGroupMatchingRequestedAttributeName = static fn(AttributeGroup $group): array => \array_filter(
            $group->attrs,
            static fn(Attribute $attribute): bool => $attributeClass === Type::getFQCLNFromString(
                // toCodeString() keeps the leading backslash toString() strips, so fully-qualified attributes resolve.
                $attribute->name->toCodeString(),
                $aliases,
            ),
        );
        $matchingAttributes = \array_merge(...\array_values(\array_map(
            $attributesInGroupMatchingRequestedAttributeName,
            $method->getAttrGroups(),
        )));

        if ($matchingAttributes === []) {
            return null;
        }

        return \array_merge(...\array_values(\array_map(
            $onlyStringLiteralExpressions,
            $matchingAttributes,
        )));
    }

    /**
     * $aliases resolve the attribute names and the arguments of #[DataProviderExternal]. The "Class::method"
     * references of docblock tags are resolved with $reference_aliases (of the analysed file).
     *
     * @return list<array{line: int, class: string|null, method: string, external: bool, validates_count: bool, skips_when_empty: bool}>
     *     class is null for a provider of the test's own class
     */
    private static function getDataProviders(
        ClassMethod $method,
        Aliases $aliases,
        Aliases $reference_aliases,
        ClassLikeStorage $class,
    ): array {
        return [
            ...self::getAttributeDataProviders($method, $aliases, $class),
            ...\array_map(
                static fn(array $entry): array => self::parseProviderReference(
                    $entry[0],
                    $entry[1],
                    $reference_aliases,
                ),
                self::docblockSpecials($method, $aliases)['dataProvider'] ?? [],
            ),
        ];
    }

    /** @return list<array{line: int, class: string|null, method: string, external: bool, validates_count: bool, skips_when_empty: bool}> */
    private static function getAttributeDataProviders(
        ClassMethod $method,
        Aliases $aliases,
        ClassLikeStorage $class,
    ): array {
        $providers = [];
        foreach ($method->getAttrGroups() as $group) {
            foreach ($group->attrs as $attribute) {
                $attribute_class = Type::getFQCLNFromString($attribute->name->toCodeString(), $aliases);
                $external = $attribute_class === DataProviderExternal::class;
                if (!$external && $attribute_class !== DataProvider::class) {
                    continue;
                }

                $args = self::attributeArguments($attribute);
                $position = $external ? 1 : 0;
                // PHPUnit takes a #[DataProvider] argument literally as a method name of the test class
                $class_name = $external
                    ? self::classFromExpression($args['className'] ?? $args[0] ?? null, $aliases, $class)
                    : null;
                $method_name = $args['methodName'] ?? $args[$position] ?? null;
                if (($external && $class_name === null) || !$method_name instanceof String_) {
                    continue;
                }

                $providers[] = [
                    'line' => ($external ? $attribute : $method_name)->getStartLine(),
                    'class' => $class_name,
                    'method' => $method_name->value,
                    'external' => $external,
                    'validates_count' => self::isAbsentOr(
                        $args['validateArgumentCount'] ?? $args[$position + 1] ?? null,
                        'true',
                    ),
                    'skips_when_empty' => !self::isAbsentOr(
                        $args['skipWhenEmpty'] ?? $args[$position + 2] ?? null,
                        'false',
                    ),
                ];
            }
        }

        return $providers;
    }

    /** Whether an optional argument is left out or is the literal constant */
    private static function isAbsentOr(?Expr $expression, string $constant): bool
    {
        return $expression === null
            || ($expression instanceof Expr\ConstFetch && $expression->name->toLowerString() === $constant);
    }

    /**
     * @return list<array{line: int, name: string, type: Type\Union}> datasets with a known type
     */
    private static function getTestWithDatasets(
        Codebase $codebase,
        ClassMethod $method,
        Aliases $aliases,
        MethodStorage $storage,
    ): array {
        $datasets = [];
        foreach ($method->getAttrGroups() as $group) {
            foreach ($group->attrs as $attribute) {
                $attribute_class = Type::getFQCLNFromString($attribute->name->toCodeString(), $aliases);
                $args = self::attributeArguments($attribute);
                $type = null;
                if ($attribute_class === TestWith::class) {
                    $name = '#[TestWith]';
                    $data = $args['data'] ?? $args[0] ?? null;
                    if ($data !== null) {
                        $type = DatasetTypeHandler::dataType($storage, $data->getStartFilePos());
                    }
                } elseif ($attribute_class === TestWithJson::class) {
                    $name = '#[TestWithJson]';
                    $json = $args['json'] ?? $args[0] ?? null;
                    // Psalm doesn't type a long string as a literal
                    $string = $json instanceof String_ ? $json->value : null;
                    if ($string === null && $json !== null) {
                        $json_type = DatasetTypeHandler::dataType($storage, $json->getStartFilePos());
                        $string = $json_type !== null && $json_type->isSingleStringLiteral()
                            ? $json_type->getSingleStringLiteral()->value
                            : null;
                    }
                    /** @var mixed $values */
                    $values = $string === null ? null : \json_decode($string, true);
                    if (\is_array($values)) {
                        $type = SimpleTypeInferer::infer(
                            $codebase,
                            new NodeDataProvider(),
                            (new BuilderFactory())->val($values),
                            $aliases,
                        );
                    }
                } else {
                    continue;
                }

                // Psalm reports an argument that is not an array itself
                if ($type !== null && $type->isArray()) {
                    $datasets[] = [
                        'line' => $attribute->getStartLine(),
                        'name' => $name,
                        'type' => $type,
                    ];
                }
            }
        }

        return $datasets;
    }

    /**
     * The closure of each #[DataProviderClosure] whose argument is a literal closure, by the start offset that
     * DatasetTypeHandler keys its return type by.
     *
     * @return list<array{line: int, position: int, statements: array<array-key, Node\Stmt>, validates_count: bool}>
     */
    private static function getClosureProviders(ClassMethod $method, Aliases $aliases): array
    {
        $closures = [];
        foreach ($method->getAttrGroups() as $group) {
            foreach ($group->attrs as $attribute) {
                $attribute_class = Type::getFQCLNFromString($attribute->name->toCodeString(), $aliases);
                if ($attribute_class !== self::DATA_PROVIDER_CLOSURE) {
                    continue;
                }

                $args = self::attributeArguments($attribute);
                $closure = $args['closure'] ?? $args[0] ?? null;
                if ($closure instanceof Expr\Closure || $closure instanceof Expr\ArrowFunction) {
                    $closures[] = [
                        'line' => $attribute->getStartLine(),
                        'position' => $closure->getStartFilePos(),
                        'statements' => $closure instanceof Expr\Closure
                            ? $closure->stmts
                            : [new Return_($closure->expr)],
                        'validates_count' => self::isAbsentOr(
                            $args['validateArgumentCount'] ?? $args[1] ?? null,
                            'true',
                        ),
                    ];
                }
            }
        }

        return $closures;
    }

    /**
     * "Class::method" or "method" (optionally with trailing parentheses), as written in a dataProvider
     * docblock tag.
     *
     * @psalm-mutation-free
     *
     * @return array{line: int, class: string|null, method: string, external: bool, validates_count: bool, skips_when_empty: bool}
     */
    private static function parseProviderReference(int $line, string $reference, Aliases $aliases): array
    {
        $parts = \explode('::', $reference, 2);
        $method = preg_replace('/\(\s*\)$/', '', $parts[1] ?? $parts[0]);
        assert($method !== null);

        return [
            'line' => $line,
            'class' => isset($parts[1]) ? Type::getFQCLNFromString($parts[0], $aliases) : null,
            'method' => $method,
            'external' => false,
            'validates_count' => true,
            'skips_when_empty' => false,
        ];
    }

    /**
     * PHPUnit appends the return value of every distinct depended-upon test that is not declared void or never
     * to the data provider values. Depending on a whole class passes no value.
     */
    private static function countDependencyValues(
        Codebase $codebase,
        ClassMethod $method,
        Aliases $aliases,
        ClassLikeStorage $class,
    ): int {
        $count = 0;
        $seen = [];
        foreach (self::getDependencyTargets($method, $aliases, $class) as $target) {
            if ($target !== null) {
                if (isset($seen[\strtolower($target)])) {
                    continue;
                }
                $seen[\strtolower($target)] = true;

                if (self::dependencyReturnsValue($codebase, $target) === false) {
                    continue;
                }
            }
            $count++;
        }

        return $count;
    }

    /**
     * Up to PHPUnit 12.5.39 and 13.4.2 (and on 11.5) only the first dependency counts: collecting stops at the first
     * void dependency and at the first one larger than this test. A test of the same class shares its class-level
     * size, so only size groups in the two method docblocks (PHPUnit 11) can make it larger. Newer releases skip
     * both and pass the value of any later dependency.
     */
    private static function appendsDependencyValue(
        Codebase $codebase,
        ClassLike $class_node,
        ClassLikeStorage $class,
        ClassMethod $method,
        Aliases $aliases,
    ): bool {
        $targets = self::getDependencyTargets($method, $aliases, $class);

        if (!PhpUnitVersion::stopsCollectingDependencyValuesEarly()) {
            foreach ($targets as $target) {
                if ($target !== null && self::dependencyReturnsValue($codebase, $target) === true) {
                    return true;
                }
            }

            return false;
        }

        $first = $targets[0] ?? null;
        if ($first === null || self::dependencyReturnsValue($codebase, $first) !== true) {
            return false;
        }

        [$target_class, $target_method] = \explode('::', $first);
        $target_node = \strtolower($target_class) === \strtolower($class->name)
            ? $class_node->getMethod($target_method)
            : null;
        if ($target_node === null) {
            return false;
        }

        $size_group = '/@(?:(?:group|ticket)\s+)?(?:small|medium|large)\b/';
        foreach ([$method->getDocComment(), $target_node->getDocComment()] as $docblock) {
            if ($docblock !== null && \preg_match($size_group, $docblock->getText()) === 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return bool|null null when the target method cannot be resolved
     */
    private static function dependencyReturnsValue(Codebase $codebase, string $target): ?bool
    {
        $target_class = \explode('::', $target)[0];
        $target_id = $codebase->classOrInterfaceExists($target_class)
            ? $codebase->getDeclaringMethodId($target)
            : null;
        if ($target_id === null) {
            return null;
        }

        $return_type = $codebase->methods->getStorage(MethodIdentifier::wrap($target_id))->signature_return_type;

        return $return_type === null || !($return_type->isVoid() || $return_type->isNever());
    }

    /**
     * getAttributeDataProviders() leaves out the attributes it cannot read, such as #[DataProvider(self::NAME)] and
     * #[DataProviderClosure], which is named by string as not every supported PHPUnit version has it.
     */
    private static function countProviderAttributes(ClassMethod $method, Aliases $aliases): int
    {
        $provider_attributes = [
            DataProvider::class,
            DataProviderExternal::class,
            self::DATA_PROVIDER_CLOSURE,
        ];
        $count = 0;
        foreach ($method->getAttrGroups() as $group) {
            foreach ($group->attrs as $attribute) {
                $attribute_class = Type::getFQCLNFromString($attribute->name->toCodeString(), $aliases);
                if (\in_array($attribute_class, $provider_attributes, true)) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * PHPUnit only runs public methods as tests, whatever their name or #[Test] says. A trait method has the
     * visibility the class appearing with it imports it with, which a subclass inherits. A method the class declares
     * itself keeps its own.
     *
     * @param lowercase-string $name_lc the name the class knows the method by
     *
     * @internal
     */
    public static function isPublicMethod(
        Codebase $codebase,
        ClassLikeStorage $class,
        MethodStorage $method,
        string $name_lc,
    ): bool {
        $declaring_id = $class->declaring_method_ids[$name_lc] ?? null;
        $appearing_id = $class->appearing_method_ids[$name_lc] ?? null;
        $visibility = $method->visibility;

        if (
            $declaring_id !== null
            && $appearing_id !== null
            && $codebase->classlike_storage_provider->get($declaring_id->fq_class_name)->is_trait
        ) {
            $visibility = $codebase->classlike_storage_provider->get($appearing_id->fq_class_name)
                ->trait_visibility_map[$appearing_id->method_name] ?? $visibility;
        }

        return $visibility === ClassLikeAnalyzer::VISIBILITY_PUBLIC;
    }

    /**
     * An upper bound of the methods the class-like declares with PHPUnit metadata, as afterClassLikeVisit() found
     * them: a method outside it has no attribute and no docblock tag PHPUnit 11 reads. The methods in it and the ones
     * a test case names test* still go through every check. Null when unknown: the storage was cached by an older
     * version of the plugin.
     *
     * @return array<lowercase-string, true>|null
     *
     * @psalm-mutation-free
     *
     * @internal
     */
    public static function methodsWithMetadata(ClassLikeStorage $storage): ?array
    {
        $metadata = (array) ($storage->custom_metadata[__NAMESPACE__] ?? []);

        /** @var array<lowercase-string, true>|null */
        return $metadata['with_metadata'] ?? null;
    }

    /**
     * PHPUnit's ParserChain ignores docblock annotations on a class or method that has any PHPUnit attribute.
     *
     * @internal
     */
    public static function hasPhpUnitAttribute(ClassLike|ClassMethod $node, Aliases $aliases): bool
    {
        foreach ($node->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $attribute_class = Type::getFQCLNFromString($attribute->name->toCodeString(), $aliases);
                if (\str_starts_with($attribute_class, 'PHPUnit\\Framework\\Attributes\\')) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return list<string|null> "Class::method" per method dependency, null when the target is not a literal
     */
    private static function getDependencyTargets(ClassMethod $method, Aliases $aliases, ClassLikeStorage $class): array
    {
        $targets = [];
        foreach ($method->getAttrGroups() as $group) {
            foreach ($group->attrs as $attribute) {
                $attribute_class = Type::getFQCLNFromString($attribute->name->toCodeString(), $aliases);
                if (!isset(self::DEPENDS_ATTRIBUTES[$attribute_class])) {
                    continue;
                }

                $args = self::attributeArguments($attribute);

                $is_external = self::DEPENDS_ATTRIBUTES[$attribute_class];
                $target_name = $args['methodName'] ?? $args[$is_external ? 1 : 0] ?? null;
                $target_class = $is_external
                    ? self::classFromExpression($args['className'] ?? $args[0] ?? null, $aliases, $class)
                    : $class->name;
                if ($target_name instanceof String_ && $target_name->value === 'class') {
                    continue; // PHPUnit treats this as a class dependency, which passes no value
                }

                $targets[] = $target_class !== null && $target_name instanceof String_
                    ? $target_class . '::' . $target_name->value
                    : null;
            }
        }

        foreach (self::docblockSpecials($method, $aliases)['depends'] ?? [] as [, $value]) {
            $is_target = \preg_match('/^(?:!?(?:clone|shallowClone)\s+)?(\S+)/', $value, $matches) === 1;
            if (!$is_target || \str_ends_with(\strtolower($matches[1]), '::class')) {
                continue;
            }

            $target = $matches[1];
            $targets[] = \str_contains($target, '::') ? \ltrim($target, '\\') : $class->name . '::' . $target;
        }

        return $targets;
    }

    /**
     * @return array<array-key, Expr> named arguments by name, the others by position
     * @psalm-mutation-free
     * @internal
     */
    public static function attributeArguments(Attribute $attribute): array
    {
        $args = [];
        foreach ($attribute->args as $position => $arg) {
            $args[$arg->name?->toString() ?? $position] = $arg->value;
        }

        return $args;
    }

    /** @internal */
    public static function classFromExpression(
        ?Expr $expression,
        Aliases $aliases,
        ClassLikeStorage $class,
    ): ?string {
        if ($expression instanceof String_) {
            return \ltrim($expression->value, '\\');
        }

        $is_class_fetch = $expression instanceof ClassConstFetch
            && $expression->class instanceof Name
            && $expression->name instanceof Identifier
            && $expression->name->toLowerString() === 'class';
        if (!$is_class_fetch) {
            return null;
        }

        if ($expression->class->isSpecialClassName()) {
            return $expression->class->toLowerString() === 'parent' ? $class->parent_class : $class->name;
        }

        return Type::getFQCLNFromString($expression->class->toCodeString(), $aliases);
    }

    /**
     * Whether PHPUnit runs the method itself when it is public
     *
     * @internal
     */
    public static function isTestOrHook(ClassMethod $method, Aliases $aliases): bool
    {
        $name = $method->name->toLowerString();
        $run_by_phpunit = ['test', 'before', 'after', 'preCondition', 'postCondition', 'beforeClass', 'afterClass'];

        return \str_starts_with($name, 'test')
            || isset(FixtureMethods::NAMES[$name])
            || \array_intersect($run_by_phpunit, \array_keys(self::getSpecials($method, $aliases))) !== [];
    }

    /** @param array<string, list<array{int, string}>> $specials */
    private static function isHook(array $specials, MethodStorage $storage): bool
    {
        // PHPUnit runs the class-level hooks only when they are static
        return isset($specials['before'])
            || isset($specials['after'])
            || isset($specials['preCondition'])
            || isset($specials['postCondition'])
            || ($storage->is_static && (isset($specials['beforeClass']) || isset($specials['afterClass'])));
    }

    /** @return array<string, list<array{int, string}>> */
    private static function getAttributeSpecials(ClassMethod $method, Aliases $aliases): array
    {
        return \array_filter([
            'before' => self::attributeValue($method, $aliases, Before::class),
            'after' => self::attributeValue($method, $aliases, After::class),
            'preCondition' => self::attributeValue($method, $aliases, PreCondition::class),
            'postCondition' => self::attributeValue($method, $aliases, PostCondition::class),
            'beforeClass' => self::attributeValue($method, $aliases, BeforeClass::class),
            'afterClass' => self::attributeValue($method, $aliases, AfterClass::class),
            'test' => self::attributeValue($method, $aliases, Test::class),
        ], static fn(?array $special): bool => $special !== null);
    }

    /** @param array<array-key, string> $suppressed_issues */
    private static function reportMalformedTags(
        ClassLike|ClassMethod $node,
        CodeLocation $location,
        array $suppressed_issues,
    ): void {
        // Nothing is read from a docblock on PHPUnit 12, malformed or not
        if (PhpUnitVersion::ignoresDocblockMetadata()) {
            return;
        }

        foreach (DocblockSpecials::malformed($node) as ['tag' => $tag, 'line' => $line, 'problem' => $problem]) {
            IssueBuffer::accepts(new InvalidPhpUnitAnnotation(
                'Annotation "@' . $tag . '" ' . $problem,
                $location->setCommentLine($line),
            ), $suppressed_issues);
        }
    }
}
