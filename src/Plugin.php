<?php

namespace Psalm\PhpUnitPlugin;

use Psalm\PhpUnitPlugin\Issue\InvalidDataProvider;
use Psalm\PhpUnitPlugin\Issue\MissingParentCall;
use Psalm\PhpUnitPlugin\Issue\UnspecificBooleanAssertion;
use Psalm\PhpUnitPlugin\Issue\UnspecificCountAssertion;
use Psalm\PhpUnitPlugin\Issue\UnspecificEmptyAssertion;
use Psalm\PhpUnitPlugin\Issue\UnspecificEqualsAssertion;
use Psalm\PhpUnitPlugin\Issue\UnspecificNullAssertion;
use Psalm\Plugin\PluginEntryPointInterface;
use Psalm\Plugin\PluginFileReads;
use Psalm\Plugin\PluginFileReadsInterface;
use Psalm\Plugin\PluginFixableIssuesInterface;
use Psalm\Plugin\RegistrationInterface;

/** @psalm-suppress UnusedClass */
final class Plugin implements PluginEntryPointInterface, PluginFileReadsInterface, PluginFixableIssuesInterface
{
    /** Every name that TestCaseHandler tries, not only the one it finds: a phpunit.xml added later wins over the others. */
    #[\Override]
    public function getFileReads(?\SimpleXMLElement $config = null): PluginFileReads
    {
        return PluginFileReads::only(['phpunit.xml', 'phpunit.dist.xml', 'phpunit.xml.dist']);
    }

    #[\Override]
    public function __invoke(RegistrationInterface $psalm, ?\SimpleXMLElement $config = null): void
    {
        $psalm->addStubFile(__DIR__ . '/../stubs/TestCase.phpstub');

        class_exists(Hooks\TestCaseHandler::class, true);
        $psalm->registerHooksFromClass(Hooks\TestCaseHandler::class);

        class_exists(Hooks\TestSuiteFileHandler::class, true);
        $psalm->registerHooksFromClass(Hooks\TestSuiteFileHandler::class);

        class_exists(Hooks\AssertSameSuggestionHandler::class, true);
        $psalm->registerHooksFromClass(Hooks\AssertSameSuggestionHandler::class);

        class_exists(Hooks\AssertionNarrowingHandler::class, true);
        $psalm->registerHooksFromClass(Hooks\AssertionNarrowingHandler::class);

        class_exists(Hooks\EmptyAssertionSuggestionHandler::class, true);
        $psalm->registerHooksFromClass(Hooks\EmptyAssertionSuggestionHandler::class);

        class_exists(Hooks\MockMethodHandler::class, true);
        $psalm->registerHooksFromClass(Hooks\MockMethodHandler::class);

        class_exists(Hooks\IntersectionMockReturnTypeProvider::class, true);
        $psalm->registerHooksFromClass(Hooks\IntersectionMockReturnTypeProvider::class);

        class_exists(Hooks\CoversTargetHandler::class, true);
        $psalm->registerHooksFromClass(Hooks\CoversTargetHandler::class);

        class_exists(Hooks\DocblockMetadataHandler::class, true);
        $psalm->registerHooksFromClass(Hooks\DocblockMetadataHandler::class);

        class_exists(Hooks\ReflectionUseHandler::class, true);
        $psalm->registerHooksFromClass(Hooks\ReflectionUseHandler::class);

        class_exists(Hooks\MissingParentCallHandler::class, true);
        $psalm->registerHooksFromClass(Hooks\MissingParentCallHandler::class);

        class_exists(Hooks\DataProviderNarrowingHandler::class, true);
        $psalm->registerHooksFromClass(Hooks\DataProviderNarrowingHandler::class);

        class_exists(Hooks\DatasetTypeHandler::class, true);
        $psalm->registerHooksFromClass(Hooks\DatasetTypeHandler::class);

        class_exists(Hooks\ProviderReturnTypeHandler::class, true);
        $psalm->registerHooksFromClass(Hooks\ProviderReturnTypeHandler::class);

        if (!PluginConfig::fromXml($config)->ensureOverrideAttributeOnFixtureMethods) {
            class_exists(Hooks\FixtureMethodOverrideHandler::class, true);
            $psalm->registerHooksFromClass(Hooks\FixtureMethodOverrideHandler::class);
        }
    }

    #[\Override]
    public function getFixableIssues(?\SimpleXMLElement $config = null): array
    {
        return [
            InvalidDataProvider::class,
            MissingParentCall::class,
            UnspecificEqualsAssertion::class,
            UnspecificNullAssertion::class,
            UnspecificBooleanAssertion::class,
            UnspecificCountAssertion::class,
            UnspecificEmptyAssertion::class,
        ];
    }
}
