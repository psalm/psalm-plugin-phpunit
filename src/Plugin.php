<?php

namespace Psalm\PhpUnitPlugin;

use Psalm\Config;
use Psalm\PhpUnitPlugin\Issue\InvalidDataProvider;
use Psalm\PhpUnitPlugin\Issue\MissingParentCall;
use Psalm\PhpUnitPlugin\Issue\UnspecificBooleanAssertion;
use Psalm\PhpUnitPlugin\Issue\UnspecificCountAssertion;
use Psalm\PhpUnitPlugin\Issue\UnspecificEmptyAssertion;
use Psalm\PhpUnitPlugin\Issue\UnspecificEqualsAssertion;
use Psalm\PhpUnitPlugin\Issue\UnspecificNullAssertion;
use Psalm\PhpUnitPlugin\PhpUnit\TestDirectories;
use Psalm\Plugin\PluginEntryPointInterface;
use Psalm\Plugin\PluginFileReads;
use Psalm\Plugin\PluginFileReadsInterface;
use Psalm\Plugin\PluginFixableIssuesInterface;
use Psalm\Plugin\RegistrationInterface;

/** @psalm-suppress UnusedClass */
final class Plugin implements PluginEntryPointInterface, PluginFileReadsInterface, PluginFixableIssuesInterface
{
    private const HANDLERS = [
        Hooks\TestCaseHandler::class,
        Hooks\TestSuiteFileHandler::class,
        Hooks\AssertSameSuggestionHandler::class,
        Hooks\AssertionNarrowingHandler::class,
        Hooks\EmptyAssertionSuggestionHandler::class,
        Hooks\MockMethodHandler::class,
        Hooks\IntersectionMockReturnTypeProvider::class,
        Hooks\CoversTargetHandler::class,
        Hooks\DocblockMetadataHandler::class,
        Hooks\ReflectionUseHandler::class,
        Hooks\MissingParentCallHandler::class,
        Hooks\DataProviderNarrowingHandler::class,
        Hooks\DatasetTypeHandler::class,
        Hooks\ProviderReturnTypeHandler::class,
    ];

    /** Every name that TestCaseHandler tries, not only the one it finds: a phpunit.xml added later wins over the others. */
    #[\Override]
    public function getFileReads(?\SimpleXMLElement $config = null): PluginFileReads
    {
        return PluginFileReads::only(['phpunit.xml', 'phpunit.dist.xml', 'phpunit.xml.dist', 'composer.json']);
    }

    #[\Override]
    public function __invoke(RegistrationInterface $psalm, ?\SimpleXMLElement $config = null): void
    {
        $psalm->addStubFile(__DIR__ . '/../stubs/TestCase.phpstub');

        $options = PluginConfig::fromXml($config);
        if (!$options->trackTaintsInTests) {
            $psalm_config = Config::getInstance();
            foreach (TestDirectories::ofTestCodeOnly($psalm_config->base_dir) as $directory) {
                $psalm_config->ignoreTaintsInDirectory($directory);
            }
        }

        $handlers = self::HANDLERS;
        if (!$options->ensureOverrideAttributeOnFixtureMethods) {
            $handlers[] = Hooks\FixtureMethodOverrideHandler::class;
        }

        foreach ($handlers as $handler) {
            // Psalm only registers a loaded class
            \class_exists($handler);
            $psalm->registerHooksFromClass($handler);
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
