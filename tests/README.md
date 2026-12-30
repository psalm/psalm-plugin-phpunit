# Tests

Each file in `tests/psalm/<suite>/fixtures/` is one test: Psalm analyses it with the plugin, and
[`psalm-tester`](https://github.com/alies-dev/psalm-tester/blob/feat/tester-1.1-adoption/README.md#10-suites) compares
the issues with the `// error:` markers.

```bash
composer test                                                                # everything
composer test:psalm                                                          # every suite
composer test:psalm -- tests/psalm/default                                   # one suite
composer test:psalm -- tests/psalm/default/fixtures/MockMethod               # one area
composer test:psalm -- tests/psalm/default/fixtures/MockMethod/<Fixture>.php # one fixture
composer test:phpunit                                                        # Psalter, the plugin options and tests/phpt
```

## Writing a fixture

Add a file to the directory of the area it tests. The namespace is its path, so class names never clash:

```php
<?php

// Missing data provider is reported

namespace DataProviders\MissingDataProviderReported;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase
{
    #[DataProvider('provide')] // error: UndefinedMethod "MyTestCase::provide is not defined"
    public function testSomething(mixed $int): void
    {
        assertType('mixed', $int);
    }
}
```

- `// error: Type "text"` at the end of a line expects that issue there. On its own line it applies to the next line of
  code. The text is a part of the message. Several issues on one line are a list: `// error: A "text", B`.
- An error without a marker fails, so a fixture without markers means "no issues".
- `assertType('T', $value)` compares the inferred type, and fails when Psalm never reaches the call.
- An unused `@psalm-suppress` is an issue, so a suppression in a fixture proves that the issue is raised.
- An issue on a docblock tag: make it the last tag, on the line that closes the docblock.

```php
    /**
     * @return void
     * @group slow */ // error: IgnoredDocblockMetadata "use #[Group] instead"
```

Let Psalm fill in what it reports, then review it:

```bash
# in the fixture: assertType('?', $value) and // error: ?
vendor/bin/psalm-tester bless tests/psalm/default/fixtures/DataProviders/MissingDataProviderReported.php
```

A test that needs several files is a directory, `fixtures/<Area>/<Fixture>/`: run the directory. For the suites with a
`phpunit.xml`, list the paths of its test suites there.

## Suites

A suite is one `psalm.xml` and one Psalm run. Put the fixture in the suite that has what it needs:

| Suite | For |
|---|---|
| `default` | PHPUnit 12.0.0, no dead code detection |
| `dead-code` | the same with dead code detection |
| `phpunit-9.6.39-dead-code` | an unsupported PHPUnit, with dead code detection: no crash and no issues that only hold for PHPUnit 12 |
| `phpunit-12.5.39` | behaviour since PHPUnit 12.2, such as the warning about surplus values, and `validateArgumentCount` |
| `phpunit-12.5.40`, `phpunit-12.5.40-dead-code` | PHPUnit 12 after its change in collecting dependency values |
| `phpunit-13.4.2` | PHPUnit 13, `#[DataProviderClosure]` and `skipWhenEmpty` |
| `phpunit-13.4.3` | PHPUnit 13 after its change in collecting dependency values |
| `installed-phpunit` | the PHPUnit version that is installed, and Prophecy |
| `throws` | `checkForThrowsDocblock` |
| `error-level-2` | `errorLevel="2"` |
| `override-attribute-option` | `ensureOverrideAttributeOnFixtureMethods` is `false` |
| `test-suites` | code in and outside the test suites of `phpunit.xml` |
| `internal` | test code is internal: keep test code in the `Tests` namespace, since the message names each one |
| `internal-namespaces` | test code in several namespaces, all of which the message names |
| `taint` | the taint analysis, which leaves out test code |
| `api` | `markAllNonInternalCodeAsApi`, with dead code detection |

- The version is a fake `PHPUnit\Runner\Version` in `tests/psalm/phpunit/`, loaded by the `autoloader` of the suite. The
  stubs next to it declare attributes and methods that an older installed PHPUnit lacks: list them under `<stubs>` of the
  suite.
- To suppress an issue in the config for one fixture, list the file under `<issueHandlers>`.
- A class in `default/autoloaded/` is found by the autoloader but not analysed, as when Psalm runs on a single file.
- Unused code is only checked in a run of the whole suite: add `--whole-suite` to run one fixture of `dead-code` or `api`.

## Other tests

- `tests/PluginTest.php`: the options of the plugin and the files it reads.
- `tests/phpt/`: issues on several tags of one docblock, or on a tag with text below it, where no marker fits.
  `PhptTest` compares the type, line and message of every issue.
- `tests/psalter/`: Psalter turns `<Fixture>.php` into `<Fixture>.fixed.php`. The issues to fix are listed in `PsalterTest`.
