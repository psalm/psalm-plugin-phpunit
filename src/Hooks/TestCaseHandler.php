<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Hooks;

use function count;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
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
use Psalm\Internal\FileManipulation\FileManipulationBuffer;
use Psalm\Internal\MethodIdentifier;
use Psalm\Issue;
use Psalm\IssueBuffer;
use Psalm\PhpUnitPlugin\Dataset\DatasetChecker;
use Psalm\PhpUnitPlugin\Dataset\PositionalAfterNamed;
use Psalm\PhpUnitPlugin\Dataset\ProvidedDatasets;
use Psalm\PhpUnitPlugin\Dataset\ProviderType;
use Psalm\PhpUnitPlugin\Dataset\TestWithDatasets;
use Psalm\PhpUnitPlugin\Fix\DataProviderFix;
use Psalm\PhpUnitPlugin\Issue\IgnoredTestWith;
use Psalm\PhpUnitPlugin\Issue\InvalidDataProvider;
use Psalm\PhpUnitPlugin\Issue\Suppressions;
use Psalm\PhpUnitPlugin\PhpUnit\DocblockSpecials;
use Psalm\PhpUnitPlugin\PhpUnit\PhpUnitAttribute;
use Psalm\PhpUnitPlugin\PhpUnit\PhpUnitVersion;
use Psalm\PhpUnitPlugin\PhpUnit\TestMethod;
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

/** @psalm-type SuitePaths = array{rules: list<array{string, string, string}>, autoload: array<string, bool>} */
final class TestCaseHandler implements
    AfterClassLikeVisitInterface,
    AfterClassLikeAnalysisInterface,
    AfterCodebasePopulatedInterface,
    AfterMethodCallAnalysisInterface
{
    /** @var array<string, bool> attribute class => whether it names the target class explicitly */
    private const DEPENDS_ATTRIBUTES = [
        Depends::class => false,
        DependsUsingDeepClone::class => false,
        DependsUsingShallowClone::class => false,
        DependsExternal::class => true,
        DependsExternalUsingDeepClone::class => true,
        DependsExternalUsingShallowClone::class => true,
    ];

    /** @var array<string, string> attribute class => how issues name it */
    private const TEST_WITH_ATTRIBUTES = [
        TestWith::class => '#[TestWith]',
        TestWithJson::class => '#[TestWithJson]',
    ];

    /** @var array<string, SuitePaths> test suite paths by base directory */
    private static array $test_suite_paths = [];

    /** @var array<string, array<lowercase-string, true>> extension classes by base directory */
    private static array $extension_classes = [];

    private const DATA_PROVIDER_CLOSURE = 'PHPUnit\\Framework\\Attributes\\DataProviderClosure';

    /** Named by string, as not every supported PHPUnit version has them */
    private const TEST_DOX_FORMATTER = 'PHPUnit\\Framework\\Attributes\\TestDoxFormatter';
    private const TEST_DOX_FORMATTER_EXTERNAL = 'PHPUnit\\Framework\\Attributes\\TestDoxFormatterExternal';

    private const EXPECT_EXCEPTION_METHODS = [
        'phpunit\\framework\\testcase::expectexception' => true,
        'phpunit\\framework\\testcase::expectexceptioncode' => true,
        'phpunit\\framework\\testcase::expectexceptionmessage' => true,
        'phpunit\\framework\\testcase::expectexceptionmessageis' => true,
        'phpunit\\framework\\testcase::expectexceptionmessageisorcontains' => true,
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

        foreach ($codebase->classlike_storage_provider->getAll() as $name => $storage) {
            if ($name === 'phpunit\framework\testcase') {
                // PHPUnit only runs from the command line, so the test cases, which extend it, do too
                $storage->cli_only_loaded = true;
                continue;
            }

            if ($storage->is_interface || !$codebase->classExtends($name, 'PHPUnit\Framework\TestCase')) {
                continue;
            }

            // Other code calling a test case is reported
            $storage->cli_only = true;

            if (self::hasInitializers($codebase, $storage)) {
                $storage->suppressed_issues[] = 'MissingConstructor';
                // Psalm reports this one instead for a constructor that isn't the one of the stub
                if (PhpUnitVersion::isOlderThan12()) {
                    $storage->suppressed_issues[] = 'PropertyNotSetInConstructor';
                }
            }
        }

        self::markTestSuitesCliOnly($codebase);
        self::markTestCodeInternal($codebase);
    }

    /**
     * Only PHPUnit loads the classes and functions of the test suites. Other code may use those marked @api.
     */
    private static function markTestSuitesCliOnly(Codebase $codebase): void
    {
        $test_paths = self::getTestSuitePaths($codebase->config->base_dir);
        if ($test_paths['rules'] === []) {
            return;
        }

        foreach ($codebase->file_storage_provider->getAll() as $file_storage) {
            if (!$codebase->config->isInProjectDirs($file_storage->file_path)
                || !self::isInPaths($file_storage->file_path, $test_paths)
            ) {
                continue;
            }

            foreach ($file_storage->functions as $function_storage) {
                if (!$function_storage->public_api) {
                    $function_storage->cli_only_loaded = true;
                }
            }

            foreach ($file_storage->classlikes_in_file as $class_name) {
                if (!$codebase->classlike_storage_provider->has($class_name)) {
                    continue;
                }

                $storage = $codebase->classlike_storage_provider->get($class_name);
                if (!$storage->public_api) {
                    $storage->cli_only_loaded = true;
                }
            }
        }
    }

    /**
     * The users of a project can't use its test suites or test cases.
     */
    private static function markTestCodeInternal(Codebase $codebase): void
    {
        $test_paths = self::getTestSuitePaths($codebase->config->base_dir);

        $test_classes = [];
        $namespaces = [];
        $global_files = [];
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
                $global_files[$file_path] = true;
                continue;
            }

            $namespaces[$namespace] = $namespace;
            $test_classes[] = $storage;
        }

        // Psalm's internal list can't name the global namespace, so the classes that test code without a namespace names
        // get the list that matches every caller. Without a list they would be a part of the API (dead code detection)
        $global_classes = [];
        foreach ($codebase->file_storage_provider->getAll() as $file_storage) {
            $file_namespaces = \array_column($file_storage->namespace_aliases, 'namespace');
            if (isset($global_files[$file_storage->file_path])
                || (($file_namespaces === [] || \in_array('', $file_namespaces, true))
                    && self::isInPaths($file_storage->file_path, $test_paths))
            ) {
                $global_classes += $file_storage->referenced_classlikes
                    + $file_storage->required_classes
                    + $file_storage->required_interfaces;
            }
        }

        // test code may use the test code of every other namespace
        $namespaces = \array_values($namespaces);
        foreach ($test_classes as $storage) {
            $storage->internal = isset($global_classes[\strtolower($storage->name)]) ? ['\\'] : $namespaces;
        }
    }

    /**
     * The directories and files of the test suites in the PHPUnit configuration PHPUnit would use.
     *
     * @return SuitePaths
     *
     * @internal
     */
    public static function getTestSuitePaths(string $base_dir): array
    {
        return self::$test_suite_paths[$base_dir] ??= self::readTestSuitePaths($base_dir);
    }

    /**
     * The outermost directories named `test` or `tests` that hold the test suites. A test suite elsewhere, such as in
     * `modules/`, may share its directory with production code.
     *
     * @return list<string>
     *
     * @internal
     */
    public static function getTestDirectories(string $base_dir): array
    {
        $pattern = '~^' . \preg_quote((string) \realpath($base_dir), '~') . '[\\\\/](?:.+?[\\\\/])??tests?(?=[\\\\/]|$)~i';

        $directories = [];
        foreach (self::getTestSuitePaths($base_dir) as $path) {
            // a wildcard may match a file, which PHPUnit ignores
            if (\is_dir($path) && \preg_match($pattern, $path, $matches) === 1) {
                $directories[] = $matches[0];
            }
        }

        return \array_values(\array_unique($directories));
    }

    /**
     * The extensions in the PHPUnit configuration PHPUnit would use, which it creates itself.
     *
     * @return array<lowercase-string, true>
     *
     * @internal
     */
    public static function getExtensionClasses(string $base_dir): array
    {
        if (!isset(self::$extension_classes[$base_dir])) {
            $classes = [];
            $nodes = self::readConfiguration($base_dir)?->xpath('/phpunit/extensions/bootstrap/@class');
            foreach (\is_array($nodes) ? $nodes : [] as $class) {
                $classes[\strtolower(\ltrim((string) $class, '\\'))] = true;
            }
            self::$extension_classes[$base_dir] = $classes;
        }

        return self::$extension_classes[$base_dir];
    }

    private static function readConfiguration(string $base_dir): ?\SimpleXMLElement
    {
        foreach (['phpunit.xml', 'phpunit.dist.xml', 'phpunit.xml.dist'] as $file_name) {
            $config_path = $base_dir . \DIRECTORY_SEPARATOR . $file_name;
            if (\is_file($config_path)) {
                $config = @\simplexml_load_file($config_path);

                return $config === false ? null : $config;
            }
        }

        return null;
    }

    /** @return array<string, bool> Composer roots, true for production code */
    private static function autoloadPaths(string $base_dir): array
    {
        $file = $base_dir . '/composer.json';
        $composer = \is_file($file) ? (array) \json_decode((string) \file_get_contents($file), true) : [];
        $paths = [];
        foreach (['autoload-dev', 'autoload'] as $section) {
            $entries = \array_intersect_key(
                (array) ($composer[$section] ?? []),
                \array_flip(['psr-4', 'psr-0', 'classmap', 'files']),
            );
            \array_walk_recursive($entries, static function (mixed $path) use (&$paths, $base_dir, $section): void {
                if (\is_string($path) && !\str_contains($path, "\0")) {
                    $real = \realpath($base_dir . '/' . $path);
                    if ($real !== false) {
                        $paths[$real] = $section === 'autoload';
                    }
                }
            });
        }

        // Check nested roots first so autoload-dev tests/ can sit inside a production root. Ties go to autoload.
        \krsort($paths, \SORT_STRING);

        return $paths;
    }

    /** @return SuitePaths */
    private static function readTestSuitePaths(string $base_dir): array
    {
        $nodes = self::readConfiguration($base_dir)?->xpath('/phpunit/testsuites/testsuite/directory|/phpunit/testsuites/testsuite/file');
        if (!\is_array($nodes)) {
            return ['rules' => [], 'autoload' => []];
        }

        $paths = [];
        foreach ($nodes as $node) {
            $path = \trim((string) $node);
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

            $prefix = $node->getName() === 'directory' ? (string) $node['prefix'] : '';
            $suffix = $node->getName() === 'directory' ? (string) $node['suffix'] : '';
            if ($prefix !== '' && $suffix === '') {
                $suffix = 'Test.php';
            }

            foreach ($matches as $match) {
                $real_path = \realpath($match);
                if ($real_path !== false) {
                    $paths[] = [$real_path, $prefix, $suffix];
                }
            }
        }

        return ['rules' => $paths, 'autoload' => self::autoloadPaths($base_dir)];
    }

    /**
     * @param SuitePaths $paths
     *
     * @internal
     */
    public static function isInPaths(string $file_path, array $paths): bool
    {
        if ($paths['rules'] === []) {
            return false;
        }

        $file_path = \realpath($file_path) ?: $file_path;
        $name = \basename($file_path);
        $in_suite = false;
        foreach ($paths['rules'] as [$path, $prefix, $suffix]) {
            if ($file_path === $path) {
                return true;
            }
            if (!\str_starts_with($file_path, $path . \DIRECTORY_SEPARATOR)) {
                continue;
            }
            if (\str_starts_with($name, $prefix) && \str_ends_with($name, $suffix)) {
                return true;
            }
            $in_suite = true;
        }

        // A helper in a dedicated suite need not be a file PHPUnit discovers.
        if ($in_suite) {
            foreach ($paths['autoload'] as $root => $production) {
                if ($file_path === $root || \str_starts_with($file_path, $root . \DIRECTORY_SEPARATOR)) {
                    return !$production;
                }
            }
        }

        return $in_suite;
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

        // The stub has the constructor of PHPUnit 12. Older ones take other arguments and may be overridden.
        $constructor = $class_storage->methods['__construct'] ?? null;
        if (
            $constructor !== null
            && \strtolower($class_storage->name) === 'phpunit\\framework\\testcase'
            && PhpUnitVersion::isOlderThan12()
        ) {
            $class_storage->preserve_constructor_signature = false;
            $constructor->final = false;
            $constructor->variadic = true;
            $constructor->cli_only = true;
            $constructor->required_param_count = 0;
            $constructor->setParams([]);
        }

        $metadata = (array) ($class_storage->custom_metadata[__NAMESPACE__] ?? []);
        $before = self::getBeforeMethods($class_storage, $class_node, $aliases);
        if ($before !== []) {
            $metadata['before'] = $before;
        }

        $file_path = $statements_source->getFilePath();
        $file_storage = $codebase->file_storage_provider->get($file_path);

        $with_metadata = [];
        $docblock_providers = [];
        foreach ($class_node->getMethods() as $method) {
            // any attribute: at analysis, the aliases also hold the imports written after the class
            if ($method->attrGroups === [] && !DocblockSpecials::mayHoldTags($method)) {
                continue;
            }
            $with_metadata[$method->name->toLowerString()] = true;
            if (PhpUnitVersion::isOlderThan12() && DocblockSpecials::mayHoldTags($method)) {
                $docblock_providers[$method->name->toLowerString()] = DocblockSpecials::dataProviders($method);
            }

            $providers = self::getDataProviders($method, $aliases, $class_storage);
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
                || ($providers === [] && !TestWithDatasets::isUsedBy($method_storage))
                || \count($providers) < self::countProviderAttributes($method, $aliases)
            ) {
                continue;
            }

            $method_storage->custom_metadata[DataProviderNarrowingHandler::METADATA_KEY] = [
                // the test's own class is resolved at analysis, where a trait method has the class that uses it
                // and metadata cannot hold null
                'providers' => \array_map(
                    static fn(array $provider): array => ['class' => $provider['class'] ?? ''] + $provider,
                    $providers,
                ),
                'test' => PhpUnitAttribute::of($method, $aliases, Test::class) !== [],
                'depends' => self::getDependencyTargets($method, $aliases, $class_storage) !== [],
            ];
        }

        // a stub and the file it refines are visited into the same storage, the set covers both
        $metadata['with_metadata'] = $with_metadata + (array) ($metadata['with_metadata'] ?? []);
        if ($docblock_providers !== []) {
            $metadata['docblock_providers'] = $docblock_providers;
        }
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

        // PHPUnit 12 made the constructor final
        if (PhpUnitVersion::isOlderThan12()) {
            $codebase->methodExists(
                $class_storage->name . '::__construct',
                calling_method_id: 'PHPUnit\Framework\TestSuite::run',
            );
        }

        $methods_with_metadata = [];
        foreach ($class_storage->declaring_method_ids as $method_name_lc => $declaring_method_id) {
            $declaring_method_class = $declaring_method_id->fq_class_name;
            $declaring_method_name = $declaring_method_id->method_name;
            $with_metadata = $methods_with_metadata[$declaring_method_class] ??= self::methodsWithMetadata(
                $codebase->classlike_storage_provider->get($declaring_method_class),
            );

            // PHPUnit runs the methods the test case names test*, a trait alias included. Of the others it only reads
            // the metadata of their declaration.
            if (
                !isset($with_metadata[$declaring_method_name])
                && !\str_starts_with($method_name_lc, 'test')
            ) {
                continue;
            }

            $method_storage = $codebase->methods->getStorage($declaring_method_id);
            $declaring_class_storage = $codebase->classlike_storage_provider->get($declaring_method_class);
            if (!$method_storage->location) {
                continue;
            }

            self::useDocblockMetadata($codebase, $class_storage, $declaring_method_id, $method_storage->location);

            // The class declaring an inherited test does not see the providers its descendants implement
            if (!$declaring_class_storage->is_trait && $declaring_class_storage->name !== $class_storage->name) {
                self::checkInheritedTestProviders(
                    $codebase,
                    $statements_source,
                    $class_node,
                    $class_storage,
                    $method_name_lc,
                    $method_storage,
                    $declaring_class_storage,
                );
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

            $test_suppressions = Suppressions::of(
                $method_storage->location,
                $method_storage->suppressed_issues + $declaring_class_storage->suppressed_issues,
                $class_storage,
                $statements_source,
            );

            $is_test = TestMethod::isTest(
                $codebase,
                $class_storage,
                $method_storage,
                $method_name_lc,
                PhpUnitAttribute::of($stmt_method, $method_aliases, Test::class) !== [],
            );
            if ($is_test || self::isHook($stmt_method, $method_aliases, $method_storage)) {
                $codebase->methodExists(
                    (string) $declaring_method_id,
                    calling_method_id: 'PHPUnit\Framework\TestSuite::run',
                );
            }

            if (!$is_test) {
                continue;
            }

            self::useTestDoxFormatters(
                $codebase,
                $stmt_method,
                $method_aliases,
                $class_storage,
                (string) $declaring_method_id,
                $method_storage->location,
            );

            $providers = self::getDataProviders($stmt_method, $method_aliases, $class_storage);
            $closure_providers = self::getClosureProviders($stmt_method, $method_aliases);
            $provider_attributes = self::countProviderAttributes($stmt_method, $method_aliases);
            // PHPUnit ignores #[TestWith] next to any data provider
            if ($provider_attributes > 0) {
                self::reportIgnoredTestWith($stmt_method, $method_aliases, $method_storage->location, $test_suppressions);
            }
            $test_with = $provider_attributes === 0
                ? self::getTestWithDatasets($codebase, $stmt_method, $method_aliases, $method_storage)
                : [];
            if ($providers === [] && $closure_providers === [] && $test_with === []) {
                continue;
            }

            self::checkProviders(
                $codebase,
                $statements_source,
                $class_node,
                $class_storage,
                $method_name_lc,
                $method_storage,
                $providers,
                $closure_providers,
                $test_with,
                \max(\count($providers), $provider_attributes),
                self::countDependencyValues($codebase, $stmt_method, $method_aliases, $class_storage),
                self::appendsDependencyValue(
                    $codebase,
                    $class_node,
                    $class_storage,
                    $stmt_method,
                    $method_aliases,
                ),
                $test_suppressions,
            );
        }
    }

    /**
     * @param lowercase-string $method_name_lc
     * @param list<array{line: int, class: string|null, method: string, validates_count: bool, skips_when_empty: bool}> $providers
     * @param list<array{line: int, position: int, statements: array<array-key, Node\Stmt>, validates_count: bool}> $closure_providers
     * @param list<array{line: int, name: string, type: Type\Union}> $test_with
     * @param int $provider_count how many providers the test has, $providers may only be some of them
     * @param array<array-key, string> $test_suppressions
     * @param CodeLocation|null $overriding_location of the provider that overrides the one of an inherited test
     */
    private static function checkProviders(
        Codebase $codebase,
        StatementsSource $statements_source,
        ClassLike $class_node,
        ClassLikeStorage $class_storage,
        string $method_name_lc,
        MethodStorage $method_storage,
        array $providers,
        array $closure_providers,
        array $test_with,
        int $provider_count,
        int $dependency_values,
        bool $appends_dependency_value,
        array $test_suppressions,
        ?CodeLocation $overriding_location = null,
    ): void {
        $declaring_method_id = $class_storage->declaring_method_ids[$method_name_lc];
        $declaring_class_storage = $codebase->classlike_storage_provider->get($declaring_method_id->fq_class_name);
        assert($method_storage->location !== null);
        $method_name = $codebase->getCasedMethodId($class_storage->name . '::' . $method_name_lc);

        /** @var list<ProvidedDatasets> $provided_datasets */
        $provided_datasets = [];
        /** @var list<array{int, string, CodeLocation}> $empty_providers line, name and location */
        $empty_providers = [];
        foreach ($providers as $provider) {
            $datasets = self::resolveProvider(
                $codebase,
                $statements_source,
                $class_node,
                $class_storage,
                $declaring_method_id,
                $provider,
                $overriding_location ?? $method_storage->location->setCommentLine($provider['line']),
                $test_suppressions,
                is_overriding: $overriding_location !== null,
            );
            $types = \array_map(static fn(ProvidedDatasets $provided): Type\Union => $provided->type, $datasets);
            if (ProviderReturnTypeHandler::isEmpty($types)) {
                $empty_providers[] = [$provider['line'], $datasets[0]->name, $datasets[0]->location];
            }
            $provided_datasets = [...$provided_datasets, ...$datasets];
        }

        foreach ($closure_providers as $closure) {
            // A closure of a trait lives in another file than the one analysed
            if (!$declaring_class_storage->is_trait) {
                PositionalAfterNamed::report(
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
            $provided_datasets[] = new ProvidedDatasets(
                '#[DataProviderClosure]',
                $closure_return_type,
                $closure_location,
                $closure_location,
                $test_suppressions,
                validates_count: $closure['validates_count'],
            );
            if ($closure_return_type->isEmptyArray()) {
                $empty_providers[] = [$closure['line'], '#[DataProviderClosure]', $closure_location];
            }
        }

        // PHPUnit errors only when no provider of the test has a dataset. An abstract test case doesn't run,
        // and its subclasses may override the provider.
        if (
            $empty_providers !== []
            && \count($empty_providers) === $provider_count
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
            if (PositionalAfterNamed::isIn($dataset['type'])) {
                IssueBuffer::accepts(new Issue\InvalidNamedArgument(
                    'Cannot use positional argument after named argument in the dataset of ' . $dataset['name'],
                    $dataset_location,
                ), $test_suppressions);
            }

            $provided_datasets[] = new ProvidedDatasets(
                $dataset['name'],
                // checked as a provider of this one dataset
                new Type\Union([Type\Atomic\TKeyedArray::make([$dataset['type']], is_list: true)]),
                $dataset_location,
                $dataset_location,
                $test_suppressions,
            );
        }

        $checker = new DatasetChecker(
            $codebase,
            $method_storage,
            $method_name,
            self::expandParams(
                $codebase,
                $method_storage->params,
                $class_storage->name,
                $class_storage->name . '::' . $method_name_lc,
            ),
            $dependency_values,
            $appends_dependency_value,
            $test_suppressions,
        );
        foreach ($provided_datasets as $provided) {
            $checker->check($provided);
        }
    }

    /**
     * Reports what is wrong with a provider itself, and marks it as used.
     *
     * @param array{line: int, class: string|null, method: string, validates_count: bool, skips_when_empty: bool} $provider
     * @param array<array-key, string> $suppressions
     * @param bool $is_overriding whether the provider overrides the one of an inherited test
     * @return list<ProvidedDatasets> one for each type of datasets, none when they are unknown
     */
    private static function resolveProvider(
        Codebase $codebase,
        StatementsSource $statements_source,
        ClassLike $class_node,
        ClassLikeStorage $class_storage,
        MethodIdentifier $test_id,
        array $provider,
        CodeLocation $location,
        array $suppressions,
        bool $is_overriding,
    ): array {
        if ($provider['class'] !== null) {
            $fq_class_name = $provider['class'];

            if (!$codebase->classOrInterfaceExists($fq_class_name, $location)) {
                // Psalm reports the missing class of an attribute argument itself
                return [];
            }
            $apparent_provider_method_name = $fq_class_name . '::' . $provider['method'];
        } else {
            $apparent_provider_method_name = $class_storage->name . '::' . $provider['method'];
        }

        // getDeclaringMethodId() would truncate "Class::A::b" to "Class::A", so never look such a name up
        $provider_method_id = \str_contains($provider['method'], '::')
            ? null
            : $codebase->getDeclaringMethodId($apparent_provider_method_name);

        // methodExists() also marks the provider as used
        if (
            $provider_method_id === null
            || !$codebase->methodExists(
                $provider_method_id,
                calling_method_id: (string) $test_id,
                code_location: $location,
            )
        ) {
            IssueBuffer::accepts(new Issue\UndefinedMethod(
                'Provider method ' . $apparent_provider_method_name . ' is not defined',
                $location,
                $apparent_provider_method_name,
            ), $suppressions);

            return [];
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
                $location,
                $suppressions,
            );

            // Providers declared elsewhere are not read
            $provider_node = $provider_id->fq_class_name === $class_storage->name
                ? $class_node->getMethod($provider_id->method_name)
                : null;
            if ($provider_node !== null) {
                PositionalAfterNamed::report(
                    $statements_source,
                    $provider_node->stmts ?? [],
                    'a dataset provided by ' . $provider_method_id . '()',
                    $suppressions,
                );
            }
        }

        $provider_return_type = $codebase->getMethodReturnType($provider_method_id, $_);

        if (!$provider_return_type) {
            return [];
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

        // An inherited type is checked on the class declaring the test, and so is what is `mixed`
        if (
            $is_overriding
            && $inferred_types === null
            && !$provider_return_type->isEmptyArray()
            && (
                $provider_method_storage->inherited_return_type === true
                || ProviderReturnTypeHandler::hasMixed($provider_return_type)
            )
        ) {
            return [];
        }

        $provider_return_type_location = $codebase->getMethodReturnTypeLocation($provider_method_id)
            ?? $location;
        $return_type_suppressions = Suppressions::of(
            $provider_return_type_location,
            $provider_method_storage->suppressed_issues + $provider_class_storage->suppressed_issues,
            $class_storage,
            $statements_source,
        );

        return \array_map(
            static fn(Type\Union $type): ProvidedDatasets => new ProvidedDatasets(
                $provider_method_id . '()',
                ProviderType::expand(
                    $codebase,
                    $type,
                    $apparent_provider_method_name,
                    $provider['class'] ?? $class_storage->name,
                ),
                $location,
                $provider_return_type_location,
                $return_type_suppressions,
                $provider_hint,
                $provider['validates_count'],
            ),
            $provider_types,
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
                    ProviderType::expand($codebase, $param->type, $apparent_method_name, $static_class),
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
        ClassLike $class_node,
        ClassLikeStorage $class_storage,
        string $test_name_lc,
        MethodStorage $test_storage,
        ClassLikeStorage $test_class_storage,
    ): void {
        $metadata = $test_storage->custom_metadata[DataProviderNarrowingHandler::METADATA_KEY] ?? null;
        if (
            $class_storage->parent_class === null
            || !is_array($metadata)
            || !TestMethod::isTest($codebase, $class_storage, $test_storage, $test_name_lc, (bool) $metadata['test'])
        ) {
            return;
        }

        /** @var list<array{line: int, class: string, method: string, validates_count: bool, skips_when_empty: bool}> $providers */
        $providers = $metadata['providers'];
        // The values of dependencies and the templates of the parent are not resolved here
        $checks_datasets = !(bool) $metadata['depends'] && $test_class_storage->template_types === null;
        foreach ($providers as $provider) {
            $provider_name = $provider['method'];
            if ($provider['class'] !== '' || \str_contains($provider_name, '::')) {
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

            $suppressions = Suppressions::of(
                $provider_storage->location,
                $provider_storage->suppressed_issues
                    + $codebase->classlike_storage_provider->get($provider_id->fq_class_name)->suppressed_issues,
                $class_storage,
                $statements_source,
            );
            if (!$checks_datasets) {
                self::reportInvalidProviderSignature(
                    $codebase,
                    $provider_id,
                    $class_storage->name . '::' . $provider_name,
                    $provider_storage->location,
                    $suppressions,
                );
                continue;
            }

            self::checkProviders(
                $codebase,
                $statements_source,
                $class_node,
                $class_storage,
                $test_name_lc,
                $test_storage,
                [['class' => null] + $provider],
                [],
                [],
                \count($providers),
                0,
                false,
                $suppressions,
                $provider_storage->location,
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
        $fix = $missing === [] ? null : DataProviderFix::of($provider_id, $codebase);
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
            if (
                PhpUnitAttribute::of($stmt_method, $aliases, Before::class) !== []
                || (PhpUnitVersion::isOlderThan12() && DocblockSpecials::hasBeforeTag($stmt_method))
            ) {
                $before[$method] = true;
            }
        }

        return $before;
    }

    /**
     * @return list<array{line: int, class: string|null, method: string, validates_count: bool, skips_when_empty: bool}>
     *     class is null for a provider of the test's own class
     */
    private static function getDataProviders(
        ClassMethod $method,
        Aliases $aliases,
        ClassLikeStorage $class,
    ): array {
        $providers = [];
        foreach (PhpUnitAttribute::of($method, $aliases, DataProvider::class, DataProviderExternal::class) as $attribute) {
            $external = $attribute->class === DataProviderExternal::class;
            $position = $external ? 1 : 0;
            // PHPUnit takes a #[DataProvider] argument literally as a method name of the test class
            $class_name = $external ? $attribute->className('className', 0, $class) : null;
            $method_name = $attribute->argument('methodName', $position);
            if (($external && $class_name === null) || !$method_name instanceof String_) {
                continue;
            }

            $providers[] = [
                'line' => $external ? $attribute->line : $method_name->getStartLine(),
                'class' => $class_name,
                'method' => $method_name->value,
                'validates_count' => $attribute->flag('validateArgumentCount', $position + 1, default: true) === true,
                'skips_when_empty' => $attribute->flag('skipWhenEmpty', $position + 2, default: false) !== false,
            ];
        }

        return $providers;
    }

    /** PHPUnit calls the methods that #[TestDoxFormatter] and #[TestDoxFormatterExternal] name. */
    private static function useTestDoxFormatters(
        Codebase $codebase,
        ClassMethod $method,
        Aliases $aliases,
        ClassLikeStorage $class,
        string $test_method_id,
        CodeLocation $location,
    ): void {
        $formatters = [self::TEST_DOX_FORMATTER, self::TEST_DOX_FORMATTER_EXTERNAL];
        foreach (PhpUnitAttribute::of($method, $aliases, ...$formatters) as $attribute) {
            $external = $attribute->class === self::TEST_DOX_FORMATTER_EXTERNAL;
            $class_name = $external ? $attribute->className('className', 0, $class) : $class->name;
            $method_name = $attribute->argument('methodName', $external ? 1 : 0);
            $location = $location->setCommentLine($attribute->line);
            if (
                $class_name === null
                || !$method_name instanceof String_
                || !$codebase->classOrInterfaceExists($class_name, $location)
            ) {
                continue;
            }

            $formatter_id = $codebase->getDeclaringMethodId($class_name . '::' . $method_name->value);
            if ($formatter_id !== null) {
                $codebase->methodExists(
                    $formatter_id,
                    calling_method_id: $test_method_id,
                    code_location: $location,
                );
            }
        }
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
        foreach (PhpUnitAttribute::of($method, $aliases, ...\array_keys(self::TEST_WITH_ATTRIBUTES)) as $attribute) {
            $type = null;
            if ($attribute->class === TestWith::class) {
                $data = $attribute->argument('data', 0);
                if ($data !== null) {
                    $type = DatasetTypeHandler::dataType($storage, $data->getStartFilePos());
                }
            } else {
                $json = $attribute->argument('json', 0);
                // Psalm doesn't type a long string as a literal
                $string = $json instanceof String_ ? $json->value : null;
                if ($string === null && $json !== null) {
                    $json_type = DatasetTypeHandler::dataType($storage, $json->getStartFilePos());
                    $string = $json_type !== null && $json_type->isSingleStringLiteral()
                        ? $json_type->getSingleStringLiteral()->value
                        : null;
                }
                $type = $string === null ? null : TestWithDatasets::jsonType($codebase, $string, $aliases);
            }

            // Psalm reports an argument that is not an array itself
            if ($type !== null && $type->isArray()) {
                $datasets[] = [
                    'line' => $attribute->line,
                    'name' => self::TEST_WITH_ATTRIBUTES[$attribute->class],
                    'type' => $type,
                ];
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
        foreach (PhpUnitAttribute::of($method, $aliases, self::DATA_PROVIDER_CLOSURE) as $attribute) {
            $closure = $attribute->argument('closure', 0);
            if ($closure instanceof Expr\Closure || $closure instanceof Expr\ArrowFunction) {
                $closures[] = [
                    'line' => $attribute->line,
                    'position' => $closure->getStartFilePos(),
                    'statements' => $closure instanceof Expr\Closure
                        ? $closure->stmts
                        : [new Return_($closure->expr)],
                    'validates_count' => $attribute->flag('validateArgumentCount', 1, default: true) === true,
                ];
            }
        }

        return $closures;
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
     * Up to PHPUnit 12.5.39 and 13.4.2 only the first dependency counts: collecting stops at the first void
     * dependency and at the first one larger than this test. A test of the same class has the same size, one of
     * another class may be larger. Newer releases skip both and pass the value of any later dependency.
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

        return \strtolower($target_class) === \strtolower($class->name) && $class_node->getMethod($target_method) !== null;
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

    /** @param array<array-key, string> $suppressions */
    private static function reportIgnoredTestWith(
        ClassMethod $method,
        Aliases $aliases,
        CodeLocation $location,
        array $suppressions,
    ): void {
        foreach (PhpUnitAttribute::of($method, $aliases, ...\array_keys(self::TEST_WITH_ATTRIBUTES)) as $attribute) {
            IssueBuffer::accepts(new IgnoredTestWith(
                'PHPUnit ignores ' . self::TEST_WITH_ATTRIBUTES[$attribute->class] . ' next to a data provider attribute',
                $location->setCommentLine($attribute->line),
            ), $suppressions);
        }
    }

    /**
     * getDataProviders() leaves out the attributes it cannot read, such as #[DataProvider(self::NAME)] and
     * #[DataProviderClosure], which is named by string as not every supported PHPUnit version has it.
     */
    private static function countProviderAttributes(ClassMethod $method, Aliases $aliases): int
    {
        return \count(PhpUnitAttribute::of(
            $method,
            $aliases,
            DataProvider::class,
            DataProviderExternal::class,
            self::DATA_PROVIDER_CLOSURE,
        ));
    }

    /**
     * An upper bound of the methods the class-like declares with PHPUnit metadata, as afterClassLikeVisit() found
     * them: a method outside it has no attribute and no docblock metadata. The methods in it and the ones
     * a test case names test* still go through every check.
     *
     * @return array<lowercase-string, true>
     *
     * @psalm-mutation-free
     *
     * @internal
     */
    public static function methodsWithMetadata(ClassLikeStorage $storage): array
    {
        $metadata = (array) ($storage->custom_metadata[__NAMESPACE__] ?? []);

        /** @var array<lowercase-string, true> */
        return $metadata['with_metadata'] ?? [];
    }

    /**
     * PHPUnit 11 and older run the methods with metadata in their docblock, and the providers named there. Nothing is
     * reported about these tags.
     */
    private static function useDocblockMetadata(
        Codebase $codebase,
        ClassLikeStorage $class,
        MethodIdentifier $method_id,
        CodeLocation $location,
    ): void {
        $storage = $codebase->classlike_storage_provider->get($method_id->fq_class_name);
        /** @var array{docblock_providers?: array<lowercase-string, list<string>>} $metadata only with an old PHPUnit */
        $metadata = (array) ($storage->custom_metadata[__NAMESPACE__] ?? []);
        $providers = $metadata['docblock_providers'][$method_id->method_name] ?? null;
        if ($providers === null) {
            return;
        }

        $codebase->methodExists((string) $method_id, calling_method_id: 'PHPUnit\Framework\TestSuite::run');

        foreach ($providers as $provider) {
            $target = \str_contains($provider, '::') ? \ltrim($provider, '\\') : $class->name . '::' . $provider;
            $provider_id = $codebase->classOrInterfaceOrEnumExists(\explode('::', $target)[0], $location)
                ? $codebase->getDeclaringMethodId($target)
                : null;
            if ($provider_id !== null) {
                $codebase->methodExists($provider_id, calling_method_id: (string) $method_id);
            }
        }
    }

    /**
     * @return list<string|null> "Class::method" per method dependency, null when the target is not a literal
     */
    private static function getDependencyTargets(ClassMethod $method, Aliases $aliases, ClassLikeStorage $class): array
    {
        $targets = [];
        foreach (PhpUnitAttribute::of($method, $aliases, ...\array_keys(self::DEPENDS_ATTRIBUTES)) as $attribute) {
            $is_external = self::DEPENDS_ATTRIBUTES[$attribute->class];
            $target_name = $attribute->argument('methodName', $is_external ? 1 : 0);
            $target_class = $is_external ? $attribute->className('className', 0, $class) : $class->name;
            if ($target_name instanceof String_ && $target_name->value === 'class') {
                continue; // PHPUnit treats this as a class dependency, which passes no value
            }

            $targets[] = $target_class !== null && $target_name instanceof String_
                ? $target_class . '::' . $target_name->value
                : null;
        }

        return $targets;
    }

    private static function isHook(ClassMethod $method, Aliases $aliases, MethodStorage $storage): bool
    {
        $hooks = [Before::class, After::class, PreCondition::class, PostCondition::class];
        // PHPUnit runs the class-level hooks only when they are static
        if ($storage->is_static) {
            $hooks = [...$hooks, BeforeClass::class, AfterClass::class];
        }

        return PhpUnitAttribute::of($method, $aliases, ...$hooks) !== [];
    }
}
