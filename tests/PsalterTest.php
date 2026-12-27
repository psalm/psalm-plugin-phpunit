<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Psalter turns tests/psalter/<fixture>.php into <fixture>.fixed.php. The fixtures with the same issues and config
 * share one run, and the runs go in parallel.
 */
final class PsalterTest extends TestCase
{
    private const SUPPRESSED = '<PluginIssue name="UnspecificEqualsAssertion" errorLevel="suppress"/>';
    private const OPTION_OFF = '<ensureOverrideAttributeOnFixtureMethods value="false"/>';

    /** @var array<string, array{directory: string, process: resource, output: resource, exit: int|null}> */
    private static array $runs = [];

    /** @return iterable<string, array{0: string, 1: string, 2?: int, 3?: string, 4?: string}> fixture, issues, error level,
     *     issue handlers, plugin options */
    public static function fixtures(): iterable
    {
        foreach ([
            ['PsalterReplacesAssertEqualsAssertSame', 'UnspecificEqualsAssertion'],
            ['PsalterReplacesAssertSameNullTrueFalseDedicated', 'UnspecificNullAssertion,UnspecificBooleanAssertion'],
            ['PsalterFixesOnlyRequestedAssertionIssue', 'UnspecificNullAssertion'],
            ['PsalterFixesAssertionIssuesAll', 'all'],
            ['PsalterKeepsSuppressedAssertionIssue', 'UnspecificEqualsAssertion'],
            ['PsalterKeepsAssertionIssueSuppressedConfig', 'UnspecificEqualsAssertion', 1, self::SUPPRESSED],
            ['PsalterFixesAssertionsReportedInfoBelowErrorLevel1', 'UnspecificEqualsAssertion', 2],
            ['PsalterFixesMultiLineAssertions', 'UnspecificNullAssertion,UnspecificBooleanAssertion,UnspecificEqualsAssertion'],
            ['PsalterKeepsAssertionCallablesPassedArrayMap', 'UnspecificEqualsAssertion'],
            ['PsalterKeepsAssertionsReceiverMayNotTestCase', 'UnspecificNullAssertion'],
            ['PsalterKeepsStaticAssertionsClassStringMayNotTestCase', 'UnspecificNullAssertion'],
            ['PsalterFixesAssertionsTemplatedTestCaseReceiver', 'UnspecificNullAssertion'],
            ['PsalterReplacesCountComparisonsAssertCount', 'UnspecificCountAssertion'],
            ['PsalterKeepsCountComparisonsOtherThanUsualOnes', 'UnspecificCountAssertion'],
            ['PsalterFixesAssertEmptyAssertNotEmpty', 'UnspecificEmptyAssertion'],
            ['PsalterFixesOnlyPlainEmptyAssertions', 'UnspecificEmptyAssertion'],
            ['PsalterKeepsAssertionsWhoseMethodNameDynamic', 'UnspecificEmptyAssertion,UnspecificNullAssertion'],
            ['PsalterMakesDataProvidersPublicStatic', 'InvalidDataProvider'],
            ['PsalterFixesDataProvidersParentAnotherClassTheirOwnFile', 'InvalidDataProvider'],
            ['PsalterFixesDataProvidersParentAnotherClassTheirOwnFileShared', 'InvalidDataProvider'],
            ['PsalterKeepsDataProvidersMayNeedInstance', 'InvalidDataProvider'],
            ['PsalterKeepsDataProvidersOtherDeclarationsPHPUnitDepend', 'InvalidDataProvider'],
            ['PsalterAddsOverrideAttributeOnlyFixtureMethodsWithout', 'MissingOverrideAttribute', 1, '', self::OPTION_OFF],
            ['PsalterAddsParentCallLastTearDownMethodsFirstOthers', 'MissingParentCall'],
            ['PsalterKeepsFixtureMethodsWhoseParentCallMaySkippedRun', 'MissingParentCall'],
        ] as $case) {
            yield $case[0] => $case;
        }
    }

    public static function setUpBeforeClass(): void
    {
        $groups = [];
        foreach (self::fixtures() as $case) {
            $groups[self::group($case[1], $case[2] ?? 1, $case[3] ?? '', $case[4] ?? '')][] = $case;
        }

        foreach ($groups as $group => $cases) {
            [, $issues, $level, $handlers, $options] = $cases[0] + [2 => 1, 3 => '', 4 => ''];
            $directory = \sys_get_temp_dir() . '/psalter-' . \bin2hex(\random_bytes(5));
            \mkdir($directory);
            \file_put_contents($directory . '/psalm.xml', self::config($level, $handlers, $options));
            foreach ($cases as [$fixture]) {
                \copy(self::path($fixture), $directory . '/' . $fixture . '.php');
            }

            $output = \tmpfile();
            self::assertNotFalse($output);
            $process = \proc_open(
                [\PHP_BINARY, __DIR__ . '/../vendor/bin/psalter', '--no-progress', '--no-cache', '--issues=' . $issues],
                [1 => $output, 2 => $output],
                $pipes,
                $directory,
            );
            self::assertNotFalse($process);
            self::$runs[$group] = ['directory' => $directory, 'process' => $process, 'output' => $output, 'exit' => null];
        }
    }

    public static function tearDownAfterClass(): void
    {
        foreach (self::$runs as $run) {
            if ($run['exit'] === null) {
                \proc_close($run['process']);
            }
            \array_map(unlink(...), (array) \glob($run['directory'] . '/*'));
            \rmdir($run['directory']);
        }

        self::$runs = [];
    }

    #[DataProvider('fixtures')]
    public function testPsalterFixes(
        string $fixture,
        string $issues,
        int $level = 1,
        string $handlers = '',
        string $options = '',
    ): void {
        $group = self::group($issues, $level, $handlers, $options);
        self::$runs[$group]['exit'] ??= \proc_close(self::$runs[$group]['process']);
        $run = self::$runs[$group];

        self::assertSame(0, $run['exit'], (string) \stream_get_contents($run['output'], offset: 0));
        self::assertSame(
            self::code(self::path($fixture . '.fixed')),
            self::code($run['directory'] . '/' . $fixture . '.php'),
        );
    }

    private static function path(string $fixture): string
    {
        return __DIR__ . '/psalter/' . $fixture . '.php';
    }

    /** The code from the namespace on: the title above it is only in the fixture. */
    private static function code(string $path): string
    {
        self::assertFileExists($path);
        $code = \strstr((string) \file_get_contents($path), 'namespace ');
        self::assertIsString($code, $path . ' declares no namespace');

        return $code;
    }

    private static function group(string $issues, int $level, string $handlers, string $options): string
    {
        return \implode("\0", [$issues, $level, $handlers, $options]);
    }

    private static function config(int $level, string $handlers, string $options): string
    {
        $autoloader = __DIR__ . '/psalm/phpunit/12.0.0.php';

        return <<<XML
            <?xml version="1.0"?>
            <psalm errorLevel="{$level}" findUnusedCode="false" findUnusedPsalmSuppress="true" autoloader="{$autoloader}">
              <projectFiles>
                <directory name="."/>
              </projectFiles>
              <plugins>
                <pluginClass class="Psalm\PhpUnitPlugin\Plugin">{$options}</pluginClass>
              </plugins>
              <issueHandlers>
                <MissingClassConstType errorLevel="suppress"/>
                <DeprecatedMethod errorLevel="suppress"/>
                {$handlers}
              </issueHandlers>
            </psalm>

            XML;
    }
}
