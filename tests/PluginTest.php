<?php

declare(strict_types=1);

namespace Psalm\PhpUnitPlugin\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psalm\PhpUnitPlugin\Plugin;

/** The options of the plugin and the files it reads, which need a config or a run that no suite of tests/psalm has. */
final class PluginTest extends TestCase
{
    private const FIXTURE_METHOD = <<<'PHP'
        <?php
        namespace NS;

        final class MyTestCase extends \PHPUnit\Framework\TestCase {
            protected function setUp(): void {
                parent::setUp();
            }
        }
        PHP;

    private string $directory;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = \sys_get_temp_dir() . '/plugin-' . \bin2hex(\random_bytes(5));
        \mkdir($this->directory);
    }

    #[\Override]
    protected function tearDown(): void
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        /** @var \SplFileInfo $file */
        foreach ($files as $file) {
            $file->isDir() ? \rmdir($file->getPathname()) : \unlink($file->getPathname());
        }
        \rmdir($this->directory);

        parent::tearDown();
    }

    public function testFixtureMethodsNeedTheOverrideAttributeWhenTheOptionIsOn(): void
    {
        $this->write('<ensureOverrideAttributeOnFixtureMethods value="true"/>');

        [$exitCode, $output] = $this->psalm('--no-cache', '--output-format=json');

        self::assertSame(2, $exitCode, $output);
        /** @var list<array{type: string, message: string}> $issues */
        $issues = \json_decode($output, true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(
            [['MissingOverrideAttribute', 'Method NS\MyTestCase::setUp should have the "Override" attribute']],
            \array_map(static fn(array $issue): array => [$issue['type'], $issue['message']], $issues),
        );
    }

    public function testThePluginDeclaresItsComposerFileRead(): void
    {
        self::assertContains('composer.json', (new Plugin())->getFileReads()->paths);
    }

    public function testAnInvalidValueOfAnOptionIsRefused(): void
    {
        $this->write('<ensureOverrideAttributeOnFixtureMethods value="no"/>');

        [$exitCode, $output] = $this->psalm('--no-cache');

        self::assertNotSame(0, $exitCode);
        self::assertStringContainsString(
            "Invalid value 'no' of <ensureOverrideAttributeOnFixtureMethods>. Valid values: 'true', 'false'.",
            $output,
        );
    }

    /** An overlay needs the references that an earlier run records. The file overlays itself: only its name matters. */
    #[DataProvider('phpunitConfigurations')]
    public function testAnOverlayOfAPhpunitConfigurationIsRefused(string $file): void
    {
        $this->write();
        \file_put_contents(
            $this->directory . '/' . $file,
            '<phpunit><testsuites><testsuite name="unit"><directory>tests</directory></testsuite></testsuites></phpunit>',
        );

        [, $output] = $this->psalm('--record-references');
        self::assertStringContainsString('MissingOverrideAttribute', $output);
        [, $output] = $this->psalm('--overlay=' . $file . '=' . $file, '--output-format=json');

        /** @var array{error?: array{kind: string, message: string}} $answer */
        $answer = \json_decode($output, true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame('unsupported', $answer['error']['kind'] ?? null, $output);
        self::assertStringContainsString('/' . $file . ' is read by the plugin ', $answer['error']['message'] ?? '');
    }

    /** @return iterable<string, array{string}> */
    public static function phpunitConfigurations(): iterable
    {
        foreach (['phpunit.xml', 'phpunit.dist.xml', 'phpunit.xml.dist'] as $file) {
            yield $file => [$file];
        }
    }

    private function write(string $options = ''): void
    {
        $autoloader = __DIR__ . '/psalm/phpunit/12.0.0.php';
        \file_put_contents($this->directory . '/code.php', self::FIXTURE_METHOD);
        \file_put_contents($this->directory . '/psalm.xml', <<<XML
            <?xml version="1.0"?>
            <psalm errorLevel="1" findUnusedCode="false" autoloader="{$autoloader}">
              <projectFiles>
                <file name="code.php"/>
              </projectFiles>
              <plugins>
                <pluginClass class="Psalm\PhpUnitPlugin\Plugin">{$options}</pluginClass>
              </plugins>
            </psalm>

            XML);
    }

    /** @return array{int, string} the exit code, and the output with that of STDERR if there is any */
    private function psalm(string ...$arguments): array
    {
        $errors = $this->directory . '/errors.txt';
        $process = \proc_open(
            [\PHP_BINARY, __DIR__ . '/../vendor/bin/psalm', '--no-progress', ...$arguments],
            [1 => ['pipe', 'w'], 2 => ['file', $errors, 'w']],
            $pipes,
            $this->directory,
            ['XDG_CACHE_HOME' => $this->directory . '/cache'] + \getenv(),
        );
        self::assertNotFalse($process);
        $output = (string) \stream_get_contents($pipes[1]);
        $exitCode = \proc_close($process);

        return [$exitCode, $output === '' ? (string) \file_get_contents($errors) : $output];
    }
}
