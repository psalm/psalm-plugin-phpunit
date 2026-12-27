<?php

declare(strict_types=1);

namespace PsalmTest\PhpUnitPlugin;

use Behat\Behat\Context\Context as BehatContext;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/** @psalm-suppress UnusedClass psalm does not understand Behat context marker interfaces (yet) */
final class Context implements BehatContext
{
    /** @var non-empty-string|null */
    private ?string $scenarioDirectory = null;
    private const DEFAULT_PREAMBLE = "<?php\nnamespace NS;\nuse PHPUnit\\Framework\\TestCase;\n";

    private int $errorLevel = 1;
    private bool $checksForThrowsDocblock = false;
    private ?string $autoloader = null;
    /** @var list<string> */
    private array $suppressedIssues = [];
    /** @var list<string> */
    private array $suppressedPluginIssues = [];
    /** @var array<string, string> */
    private array $pluginOptions = [];
    /** @var list<string> */
    private array $ignoredExceptions = [];
    /** @var list<string> */
    private array $ignoredPackages = [];
    private ?string $phpunitVersion = null;
    /** @var list<string> file names in tools/behat/stubs */
    private array $phpunitStubs = [];
    private bool $marksAllNonInternalCodeAsApi = false;
    private string $codePreamble = self::DEFAULT_PREAMBLE;
    private bool $hasWindowsLineEndings = false;
    private ?string $processOutput = null;
    private int $exitCode = 0;
    private bool $processFailed = false;
    /** @var list<array{type: string, message: string, line: int|null}> */
    private array $errors = [];

    private readonly Filesystem $filesystem;

    public function __construct()
    {
        $this->filesystem = new Filesystem();
    }

    #[BeforeScenario]
    public function makeScenarioDirectory(): void
    {
        $name = __DIR__ . '/../run/' . \bin2hex(\random_bytes(5));

        $this->filesystem->mkdir($name);

        $this->scenarioDirectory = $name;
    }

    #[AfterScenario]
    public function cleanUpScenario(): void
    {
        $this->filesystem->remove([
            $this->scenarioDirectory(),
            $this->scenarioDirectory() . '-cache',
            $this->versionShimFile(),
        ]);
    }

    /** @psalm-assert true $condition */
    private static function invariant(bool $condition, string $message, string|int ...$args): void
    {
        if (!$condition) {
            throw new \RuntimeException(\sprintf($message, ...$args));
        }
    }

    /** @param list<array{type: string, message: string, line: int|null}> $errors */
    private static function json(array $errors): string
    {
        return \json_encode($errors, \JSON_PRETTY_PRINT | \JSON_THROW_ON_ERROR);
    }

    /** @return non-empty-string */
    private function scenarioDirectory(): string
    {
        $directory = $this->scenarioDirectory;

        self::invariant($directory !== null, "Scenario directory missing");

        return $directory;
    }

    private function processOutput(): string
    {
        $output = $this->processOutput;

        self::invariant($output !== null, "No process output produced: did Psalm run?");

        return $output;
    }

    private function writeFile(string $file, string $contents): void
    {
        $this->filesystem->dumpFile($this->scenarioDirectory() . '/' . $file, $contents);
    }

    /** @param list<string> $arguments */
    private function process(string $binary, array $arguments): Process
    {
        return new Process(
            [__DIR__ . '/../../../vendor/bin/' . $binary, '--no-progress', '--no-cache', ...$arguments],
            $this->scenarioDirectory(),
            timeout: null,
        );
    }

    /** @param list<string> $additionalFlags */
    private function runPsalm(array $additionalFlags): void
    {
        $this->writeConfig();

        $process = $this->process('psalm', ['--output-format=json', ...$additionalFlags]);
        $this->exitCode = $process->run();
        $this->processOutput = $process->getOutput();

        if ($this->exitCode === 0) {
            return;
        }

        $this->processFailed = true;
        /** @var list<array{type: string, message: string, line_from: int}> $errors */
        $errors = \json_decode($this->processOutput, true, flags: \JSON_THROW_ON_ERROR);
        $this->errors = \array_map(
            // Psalm >= 7.0.1 reports "seems to have no effect, its result is not used"
            // for unused pure calls: older versions say "is not used". The suite runs on both.
            static fn(array $error): array => [
                'type' => $error['type'],
                'message' => \str_replace(' seems to have no effect, its result is not used', ' is not used', $error['message']),
                'line' => $error['line_from'],
            ],
            $errors,
        );
    }

    #[Given('the error level is :level')]
    public function theErrorLevelIs(int $level): void
    {
        $this->errorLevel = $level;
    }

    #[Given('the config marks all non-internal code as API')]
    public function theConfigMarksAllNonInternalCodeAsApi(): void
    {
        $this->marksAllNonInternalCodeAsApi = true;
    }

    #[Given('Psalm checks for throws docblocks')]
    public function psalmChecksForThrowsDocblocks(): void
    {
        $this->checksForThrowsDocblock = true;
    }

    #[Given('the config uses the autoloader :file')]
    public function theConfigUsesTheAutoloader(string $file): void
    {
        $this->autoloader = $file;
    }

    #[Given('the config suppresses the issue :issue')]
    public function theConfigSuppressesTheIssue(string $issue): void
    {
        $this->suppressedIssues[] = $issue;
    }

    #[Given('the config suppresses the plugin issue :issue')]
    public function theConfigSuppressesThePluginIssue(string $issue): void
    {
        $this->suppressedPluginIssues[] = $issue;
    }

    #[Given('the plugin option :option is :value')]
    public function thePluginOptionIs(string $option, string $value): void
    {
        $this->pluginOptions[$option] = $value;
    }

    #[Given('Psalm ignores the exception :class')]
    public function psalmIgnoresTheException(string $class): void
    {
        $this->ignoredExceptions[] = $class;
    }

    /**
     * Psalm reports the issues of a vendor trait in the class that uses it, unless the trait's files are ignored, as
     * a project config usually does.
     */
    #[Given('Psalm ignores the vendor package :package')]
    public function psalmIgnoresTheVendorPackage(string $package): void
    {
        $this->ignoredPackages[] = $package;
    }

    /** Psalm loads the config's autoloader before analysis, and the plugin reads the version from PHPUnit\Runner\Version. */
    #[Given('PHPUnit identifies as version :version')]
    public function phpunitIdentifiesAsVersion(string $version): void
    {
        $this->phpunitVersion = $version;
    }

    /**
     * PHPUnit declares the attribute since 13.1, and the CI matrix also runs older releases: a stub makes the
     * scenario independent of the installed PHPUnit.
     */
    #[Given('PHPUnit declares the DataProviderClosure attribute')]
    public function phpunitDeclaresTheDataProviderClosureAttribute(): void
    {
        $this->phpunitStubs[] = 'DataProviderClosure.phpstub';
    }

    /**
     * The flags of the attributes are declared since PHPUnit 12.4 and 13.2.
     */
    #[Given('PHPUnit declares the DataProvider flags')]
    public function phpunitDeclaresTheDataProviderFlags(): void
    {
        $this->phpunitStubs[] = 'DataProviderFlags.phpstub';
    }

    /**
     * The shim lives beside the scenario directory, so it is not part of the analysed project.
     *
     * @return non-empty-string
     */
    private function versionShimFile(): string
    {
        return $this->scenarioDirectory() . '-phpunit-version.php';
    }

    /**
     * Unused suppressions are reported, so a scenario that suppresses an issue also proves that it is raised.
     */
    private function writeConfig(): void
    {
        $autoloader = $this->autoloader;
        $version = $this->phpunitVersion;
        if ($version !== null) {
            $autoloader = $this->writeVersionShim($version);
        }

        $attributes = \sprintf('errorLevel="%d" findUnusedCode="false" findUnusedPsalmSuppress="true"', $this->errorLevel);
        if ($this->checksForThrowsDocblock) {
            $attributes .= ' checkForThrowsDocblock="true"';
        }
        if ($this->marksAllNonInternalCodeAsApi) {
            $attributes .= ' markAllNonInternalCodeAsApi="true"';
        }
        if ($autoloader !== null) {
            $attributes .= \sprintf(' autoloader="%s"', self::xml($autoloader));
        }

        $issueHandlers = '';
        foreach (['MissingClassConstType', 'DeprecatedMethod', ...$this->suppressedIssues] as $issue) {
            $issueHandlers .= \sprintf("    <%s errorLevel=\"suppress\"/>\n", $issue);
        }
        foreach ($this->suppressedPluginIssues as $issue) {
            $issueHandlers .= \sprintf("    <PluginIssue name=\"%s\" errorLevel=\"suppress\"/>\n", self::xml($issue));
        }

        $extra = '';
        if ($this->ignoredExceptions !== []) {
            $extra .= "  <ignoreExceptions>\n";
            foreach ($this->ignoredExceptions as $class) {
                $extra .= \sprintf("    <classAndDescendants name=\"%s\"/>\n", self::xml($class));
            }
            $extra .= "  </ignoreExceptions>\n";
        }
        if ($this->phpunitStubs !== []) {
            $extra .= "  <stubs>\n";
            foreach ($this->phpunitStubs as $stub) {
                $extra .= \sprintf("    <file name=\"%s\"/>\n", self::xml(__DIR__ . '/../stubs/' . $stub));
            }
            $extra .= "  </stubs>\n";
        }

        $ignoredFiles = '<directory name="../../vendor"/>';
        foreach ($this->ignoredPackages as $package) {
            $ignoredFiles .= \sprintf(' <directory name="%s"/>', self::xml(\dirname(__DIR__, 3) . '/vendor/' . $package));
        }

        $pluginOptions = '';
        foreach ($this->pluginOptions as $option => $value) {
            $pluginOptions .= \sprintf('<%s value="%s"/>', $option, self::xml($value));
        }

        $this->writeFile('psalm.xml', <<<XML
            <?xml version="1.0"?>
            <psalm {$attributes}>
              <projectFiles>
                <directory name="."/>
                <ignoreFiles> {$ignoredFiles} </ignoreFiles>
              </projectFiles>
              <plugins>
                <pluginClass class="Psalm\PhpUnitPlugin\Plugin">{$pluginOptions}</pluginClass>
              </plugins>
              <issueHandlers>
            {$issueHandlers}  </issueHandlers>
            {$extra}</psalm>

            XML);
    }

    /**
     * Declares PHPUnit\Runner\Version and then requires the scenario's own autoloader, if any.
     *
     * @return non-empty-string the autoloader to configure
     */
    private function writeVersionShim(string $version): string
    {
        $own = $this->autoloader;
        $shim = $this->versionShimFile();
        $this->filesystem->dumpFile($shim, \sprintf(
            "<?php\nnamespace PHPUnit\\Runner {\n    final class Version\n    {\n"
            . "        public static function id(): string\n        {\n            return %s;\n        }\n\n"
            . "        public static function majorVersionNumber(): int\n        {\n            return %d;\n        }\n    }\n}\n"
            . "namespace {\n%s}\n",
            \var_export($version, true),
            (int) $version,
            $own === null ? '' : \sprintf(
                "    require_once %s;\n",
                \var_export(\str_starts_with($own, '/') ? $own : $this->scenarioDirectory() . '/' . $own, true),
            ),
        ));

        return $shim;
    }

    private static function xml(string $value): string
    {
        return \htmlspecialchars($value, \ENT_XML1 | \ENT_QUOTES);
    }

    #[Given('I have the following code preamble')]
    public function iHaveTheFollowingCodePreamble(PyStringNode $preamble): void
    {
        $this->codePreamble = $preamble->getRaw();
    }

    #[Given('I have the following code')]
    public function iHaveTheFollowingCode(PyStringNode $code): void
    {
        $this->writeFile('code.php', $this->codePreamble . "\n" . $code->getRaw());
    }

    /** Converts code.php, and the code expected in it. */
    #[Given('the code has Windows line endings')]
    public function theCodeHasWindowsLineEndings(): void
    {
        $this->hasWindowsLineEndings = true;
        $this->writeFile('code.php', \str_replace("\n", "\r\n", (string) \file_get_contents($this->scenarioDirectory() . '/code.php')));
    }

    #[When('I run Psalm')]
    public function iRunPsalm(): void
    {
        $this->runPsalm([]);
    }

    /**
     * An overlay needs the references that an earlier run records in the cache, so both runs share one next to the
     * scenario directory. The file overlays itself: only its name matters.
     */
    #[When('I run Psalm with an overlay of :file')]
    public function iRunPsalmWithAnOverlayOf(string $file): void
    {
        $this->writeConfig();

        $env = ['XDG_CACHE_HOME' => $this->scenarioDirectory() . '-cache'];
        $psalm = [__DIR__ . '/../../../vendor/bin/psalm', '--no-progress'];
        (new Process([...$psalm, '--record-references'], $this->scenarioDirectory(), $env, timeout: null))->mustRun();

        $process = new Process(
            [...$psalm, '--overlay=' . $file . '=' . $file, '--output-format=json'],
            $this->scenarioDirectory(),
            $env,
            timeout: null,
        );
        $this->exitCode = $process->run();
        $this->processOutput = $process->getOutput();
    }

    #[Then('the overlay is refused because :file is read by the plugin')]
    public function theOverlayIsRefusedBecauseTheFileIsReadByThePlugin(string $file): void
    {
        /** @var array{error?: array{kind: string, message: string}} $answer */
        $answer = \json_decode($this->processOutput(), true, flags: \JSON_THROW_ON_ERROR);
        $error = $answer['error'] ?? null;

        self::invariant(
            $error !== null
            && $error['kind'] === 'unsupported'
            && \str_contains($error['message'], '/' . $file . ' is read by the plugin '),
            "The overlay was not refused as a file of the plugin: %s",
            $this->processOutput(),
        );
    }

    #[Then('Psalm refuses the config because :message')]
    public function psalmRefusesTheConfigBecause(string $message): void
    {
        $this->writeConfig();

        $process = $this->process('psalm', []);
        $exitCode = $process->run();
        $output = $process->getOutput() . $process->getErrorOutput();

        self::invariant(
            $exitCode !== 0 && \str_contains($output, $message),
            "The config was not refused with this message: %s",
            $output,
        );
    }

    #[Then('I see no errors')]
    public function iSeeNoErrors(): void
    {
        self::invariant(
            !$this->processFailed,
            "Psalm failures encountered: %s",
            $this->processOutput(),
        );
    }

    #[Then('I see these errors')]
    public function iSeeTheseErrors(TableNode $table): void
    {
        // The Line column is optional: a missing line matches any line.
        /** @var list<array{Type: string, Message: string, Line?: string}> $rows */
        $rows = $table->getColumnsHash();
        $expectedErrors = \array_map(
            static fn(array $row): array => [
                'type' => $row['Type'],
                'message' => $row['Message'],
                'line' => isset($row['Line']) ? (int) $row['Line'] : null,
            ],
            $rows,
        );

        /**
         * @param array{type: string, message: string, line: int|null} $expected
         * @param array{type: string, message: string, line: int|null} $actual
         */
        $matches = static fn(array $expected, array $actual): bool => $expected['type'] === $actual['type']
            && $expected['message'] === $actual['message']
            && ($expected['line'] === null || $expected['line'] === $actual['line']);

        // Explicit matching: a wildcard line makes the comparison non-transitive, so it must not drive a sort.
        $unmatchedExpected = array_filter(
            $expectedErrors,
            fn(array $expected): bool => [] === array_filter(
                $this->errors,
                static fn(array $actual): bool => $matches($expected, $actual),
            ),
        );

        self::invariant(
            [] === $unmatchedExpected,
            "Some errors didn't match expected ones.\nExpected:\n%s\n\nActual:\n\n%s",
            self::json($expectedErrors),
            self::json($this->errors),
        );

        $this->errors = array_values(array_filter(
            $this->errors,
            static fn(array $actual): bool => [] === array_filter(
                $expectedErrors,
                static fn(array $expected): bool => $matches($expected, $actual),
            ),
        ));
    }

    #[Then('I see no other errors')]
    public function iSeeNoOtherErrors(): void
    {
        self::invariant(
            $this->errors === [],
            "No further errors expected, found: %s",
            self::json($this->errors),
        );
    }

    #[When('I run Psalm with dead code detection')]
    public function iRunPsalmWithDeadCodeDetection(): void
    {
        $this->runPsalm(['--find-dead-code']);
    }

    #[Then('I see exit code :exitCode')]
    public function iSeeExitCode(int $exitCode): void
    {
        self::invariant(
            $exitCode === $this->exitCode,
            "Exit code for psalm expected to be %d, found %d",
            $exitCode,
            $this->exitCode,
        );
    }

    #[Given('I have the following code in :arg1')]
    public function iHaveTheFollowingCodeIn(string $file, PyStringNode $code): void
    {
        $this->writeFile($file, $code->getRaw());
    }

    #[When('I run Psalm on :file')]
    public function iRunPsalmOn(string $file): void
    {
        $this->runPsalm([$file]);
    }

    /**
     * Applies the fixes of the given comma separated issues (or "all") to the scenario's files.
     * A non-zero exit (a rejected "--issues", a crash) lets the ProcessFailedException fail the step:
     * its message carries the exit code, STDOUT and STDERR.
     */
    #[When('I run Psalter with the issues :issues')]
    public function iRunPsalterWithTheIssues(string $issues): void
    {
        $this->runPsalter($issues, []);
    }

    /** @param list<string> $files */
    private function runPsalter(string $issues, array $files): void
    {
        $this->writeConfig();

        $process = $this->process('psalter', ['--issues=' . $issues, ...$files])->mustRun();
        $this->processOutput = $process->getOutput() . $process->getErrorOutput();
    }

    /** The analysis of single files does not know the classes of the other files that use them. */
    #[When('I run Psalter with the issues :issues on :file')]
    public function iRunPsalterWithTheIssuesOn(string $issues, string $file): void
    {
        $this->runPsalter($issues, [$file]);
    }

    /** Psalm words its summary for a coding agent differently. */
    #[Then('Psalm can fix :count of the issues on :file')]
    public function psalmCanFixOfTheIssuesOn(int $count, string $file): void
    {
        $this->writeConfig();

        $process = $this->process('psalm', [$file]);
        $process->run();

        self::invariant(
            \preg_match("~(?:automatically fix |\\[\*] )$count ~", $process->getOutput()) === 1,
            "Unexpected number of fixable issues: %s",
            $process->getOutput(),
        );
    }

    #[Then('the code in :file is')]
    public function theCodeInIs(string $file, PyStringNode $expected): void
    {
        $this->assertCode($file, $expected->getRaw());
    }

    #[Then('the code is')]
    public function theCodeIs(PyStringNode $expected): void
    {
        $code = $this->codePreamble . "\n" . $expected->getRaw();
        $this->assertCode('code.php', $this->hasWindowsLineEndings ? \str_replace("\n", "\r\n", $code) : $code);
    }

    private function assertCode(string $file, string $expected): void
    {
        $actual = (string) \file_get_contents($this->scenarioDirectory() . '/' . $file);

        self::invariant(
            $actual === $expected,
            "The code differs from the expected one. Actual code:\n%s",
            $actual,
        );
    }
}
