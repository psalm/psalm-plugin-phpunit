Feature: CliOnly

  Background:
    Given PHPUnit identifies as version "12.0.0"

  Scenario: A test case calls code that only runs from the command line
    Given I have the following code
      """
      /** @psalm-cli-only */
      final class ImportCommand
      {
          public function handle(): void {}
      }

      final class ImportCommandTest extends TestCase
      {
          public function testItImports(): void
          {
              (new ImportCommand())->handle();
          }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A test case extending an abstract test case calls code that only runs from the command line
    Given I have the following code
      """
      /** @psalm-cli-only */
      final class ImportCommand
      {
          public function handle(): void {}
      }

      abstract class CommandTestCase extends TestCase
      {
          protected function import(): void
          {
              (new ImportCommand())->handle();
          }
      }

      final class ImportCommandTest extends CommandTestCase
      {
          public function testItImports(): void
          {
              $this->import();
              (new ImportCommand())->handle();
          }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A trait of a test case calls code that only runs from the command line
    Given I have the following code
      """
      /** @psalm-cli-only */
      final class ImportCommand
      {
          public function handle(): void {}
      }

      trait ImportsData
      {
          protected function import(): void
          {
              (new ImportCommand())->handle();
          }
      }

      final class ImportCommandTest extends TestCase
      {
          use ImportsData;

          public function testItImports(): void
          {
              $this->import();
          }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A test case overrides the hooks of TestCase
    Given I have the following code
      """
      final class ImportCommandTest extends TestCase
      {
          #[\Override]
          public static function setUpBeforeClass(): void {}

          #[\Override]
          protected function setUp(): void {}

          #[\Override]
          protected function tearDown(): void {}

          public function testItImports(): void
          {
              $this->assertTrue(true);
          }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A test case implements an interface from outside the test suites
    Given I have the following code in "phpunit.xml"
      """
      <phpunit>
        <testsuites>
          <testsuite name="unit">
            <directory>tests</directory>
          </testsuite>
        </testsuites>
      </phpunit>
      """
    And I have the following code in "src/Publisher.php"
      """
      <?php
      namespace NS;

      /** @psalm-mutable */
      interface Publisher
      {
          /** @psalm-impure */
          public function publish(): void;

          /** @psalm-impure */
          public function close(): void;
      }

      /** @psalm-cli-only */
      final class ImportCommand
      {
          public function handle(): void {}
      }
      """
    And I have the following code
      """
      final class PublisherTest extends TestCase implements Publisher
      {
          #[\Override]
          public function publish(): void
          {
              (new ImportCommand())->handle();
              print_r($_GET);
              $print = static function (): void {
                  (new ImportCommand())->handle();
                  print_r($_GET);
              };
              $print();
          }

          #[\Override]
          public function close(): void {}

          #[\Override]
          public function toString(): string
          {
              return 'publisher';
          }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A test case implements an interface of a dependency
    Given I have the following code
      """
      final class ServiceTest extends TestCase implements \Psr\Container\ContainerInterface
      {
          #[\Override]
          public function get(string $id): string
          {
              print_r($_GET);

              return $id;
          }

          #[\Override]
          public function has(string $id): bool
          {
              return true;
          }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A test case inherits an interface from an abstract test case outside the test suites
    Given I have the following code
      """
      /** @psalm-mutable */
      interface ConfigProvider
      {
          /** @psalm-impure */
          public function provideConfigFilePath(): string;
      }

      abstract class RuleTestCase extends TestCase implements ConfigProvider {}

      abstract class RedeclaringTestCase extends TestCase implements ConfigProvider
      {
          #[\Override]
          abstract public function provideConfigFilePath(): string;
      }

      final class RuleTest extends RuleTestCase
      {
          #[\Override]
          public function provideConfigFilePath(): string
          {
              return 'rule.php';
          }
      }

      final class RedeclaringTest extends RedeclaringTestCase
      {
          #[\Override]
          public function provideConfigFilePath(): string
          {
              return 'rule.php';
          }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A trait shared with a production class implements an interface for a test case
    Given I have the following code
      """
      /** @psalm-cli-only */
      final class ImportCommand
      {
          public function handle(): void {}
      }

      /** @psalm-mutable */
      interface Publisher
      {
          /** @psalm-impure */
          public function publish(): void;
      }

      /** @psalm-mutable */
      interface Importer
      {
          /** @psalm-impure */
          public function import(): void;
      }

      trait PublishesInput
      {
          /** @psalm-impure */
          public function publish(): void
          {
              (new ImportCommand())->handle();
              print_r($_GET);
          }
      }

      trait ImportsInput
      {
          /** @psalm-impure */
          public function import(): void
          {
              (new ImportCommand())->handle();
              print_r($_GET);
          }
      }

      final class HtmlPublisher implements Publisher
      {
          use PublishesInput;
      }

      final class PublisherTest extends TestCase implements Publisher, Importer
      {
          use PublishesInput;
          use ImportsInput;
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                  | Message | Line |
      | CliOnlyCall           | The class NS\\ImportCommand only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first | 30 |
      | CliOnlyCall           | The method NS\\ImportCommand::handle() only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first | 30 |
      | TaintedHtml           | Detected tainted HTML | 31 |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes | 31 |
    And I see no other errors

  Scenario: An anonymous test case implements an interface from outside the test suites
    Given I have the following code
      """
      /** @psalm-mutable */
      interface Publisher
      {
          /** @psalm-impure */
          public function publish(): void;
      }

      final class PublisherTest extends TestCase
      {
          public function testItPublishes(): void
          {
              $publisher = new class ('publisher') extends TestCase implements Publisher {
                  #[\Override]
                  public function publish(): void
                  {
                      print_r($_GET);
                  }
              };
              $publisher->publish();
          }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type           | Message | Line |
      | InternalMethod | Constructor PHPUnit\\Framework\\TestCase::__construct is internal to PHPUnit but called from NS\\PublisherTest::testItPublishes | 16 |
    And I see no other errors

  Scenario: An interface implemented by a test case may still run outside of the command line
    Given I have the following code
      """
      /** @psalm-mutable */
      interface Publisher
      {
          /** @psalm-impure */
          public function publish(): void;
      }

      final class PublisherTest extends TestCase implements Publisher
      {
          #[\Override]
          public function publish(): void
          {
              print_r($_GET);
          }
      }

      final class HtmlPublisher implements Publisher
      {
          /** @psalm-impure */
          #[\Override]
          public function publish(): void
          {
              print_r($_GET);
          }
      }

      /** @psalm-impure */
      function notify(Publisher $publisher): void
      {
          $publisher->publish();
          print_r($_GET);
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                  | Message                                    | Line |
      | TaintedHtml           | Detected tainted HTML                      | 27   |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes | 27   |
      | TaintedHtml           | Detected tainted HTML                      | 35   |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes | 35   |
    And I see no other errors

  Scenario: Code requiring a test case only runs from the command line, other code using one is reported
    Given I have the following code
      """
      final class ExampleTest extends TestCase
      {
          public static function basePath(): string
          {
              return __DIR__;
          }

          /** @psalm-impure */
          public function render(): void
          {
              print_r($_GET);
          }
      }

      /** @psalm-impure */
      function render(ExampleTest $test): void
      {
          $test->render();
          print_r($_GET);
      }

      /** @psalm-impure */
      function renderIfGiven(?ExampleTest $test): void
      {
          $test?->render();
          print_r($_GET);
      }

      function create(): ExampleTest
      {
          return new ExampleTest('render');
      }

      function basePath(): string
      {
          return ExampleTest::basePath();
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                  | Message | Line |
      | TaintedHtml           | Detected tainted HTML | 30 |
      | TaintedTextWithQuotes | Detected tainted text with possible quotes | 30 |
      | InternalMethod        | Constructor PHPUnit\\Framework\\TestCase::__construct is internal to PHPUnit but called from NS\\create | 35 |
      | CliOnlyCall           | The class NS\\ExampleTest only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first | 35 |
      | CliOnlyCall           | The method NS\\ExampleTest::basePath() only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first | 40 |
    And I see no other errors

  Scenario: Test cases that can be cloned or unserialized need no check of the command line
    Given I have the following code in "src/RuleTestCase.php"
      """
      <?php
      namespace NS;

      use PHPUnit\Framework\TestCase;

      /** @psalm-mutable */
      interface ConfigProvider
      {
          /** @psalm-impure */
          public function provideConfigFilePath(): string;
      }

      abstract class RuleTestCase extends TestCase implements ConfigProvider
      {
          public function __clone() {}

          #[\Override]
          public function provideConfigFilePath(): string
          {
              return 'rule.php';
          }
      }
      """
    And I have the following code in "tests/CloneTest.php"
      """
      <?php
      namespace NS;

      final class CloneTest extends RuleTestCase
      {
          #[\Override]
          public function __clone() {}
      }
      """
    And I have the following code in "tests/UnserializeTest.php"
      """
      <?php
      namespace NS;

      final class UnserializeTest extends RuleTestCase
      {
          /** @return array<string, string> */
          public function __serialize(): array
          {
              return [];
          }

          /** @param array<string, string> $data */
          public function __unserialize(array $data): void {}
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A test suite file calls a test case at top level and in a closure
    Given I have the following code in "phpunit.xml"
      """
      <phpunit>
        <testsuites>
          <testsuite name="unit">
            <directory>tests</directory>
          </testsuite>
        </testsuites>
      </phpunit>
      """
    And I have the following code in "tests/helpers.php"
      """
      <?php
      namespace NS;

      $basePath = ExampleTest::applicationBasePath();
      $render = static fn (): string => ExampleTest::applicationBasePath();
      $nested = static function (): string {
          return (static fn (): string => ExampleTest::applicationBasePath())();
      };
      """
    And I have the following code
      """
      final class ExampleTest extends TestCase
      {
          public static function applicationBasePath(): string
          {
              return __DIR__;
          }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A closure of a test suite file bound to a test case calls its methods
    Given I have the following code in "phpunit.xml"
      """
      <phpunit>
        <testsuites>
          <testsuite name="unit">
            <directory>tests</directory>
          </testsuite>
        </testsuites>
      </phpunit>
      """
    And I have the following code in "tests/ExampleTest.php"
      """
      <?php
      namespace NS;

      /** @param \Closure(): void $test */
      function it(\Closure $test): void {}

      /** @psalm-scope-this ExampleTest */
      it(function (): void {
          $this->render();
          $this->assertTrue(true);
      });
      """
    And I have the following code
      """
      final class ExampleTest extends TestCase
      {
          public function render(): string
          {
              return '';
          }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A file outside the test suites calling a test case is reported
    Given I have the following code in "phpunit.xml"
      """
      <phpunit>
        <testsuites>
          <testsuite name="unit">
            <directory>tests</directory>
          </testsuite>
        </testsuites>
      </phpunit>
      """
    And I have the following code in "src/helpers.php"
      """
      <?php
      namespace NS;

      $basePath = ExampleTest::applicationBasePath();
      $render = static fn (): string => ExampleTest::applicationBasePath();
      """
    And I have the following code
      """
      final class ExampleTest extends TestCase
      {
          public static function applicationBasePath(): string
          {
              return __DIR__;
          }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type        | Message | Line |
      | CliOnlyCall | The method NS\\ExampleTest::applicationBasePath() only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first | 4 |
      | CliOnlyCall | The method NS\\ExampleTest::applicationBasePath() only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first | 5 |
    And I see no other errors

  Scenario: A test suite listing files marks only those files
    Given I have the following code in "phpunit.xml"
      """
      <phpunit>
        <testsuites>
          <testsuite name="unit">
            <file>tests/listed.php</file>
          </testsuite>
        </testsuites>
      </phpunit>
      """
    And I have the following code in "tests/listed.php"
      """
      <?php
      namespace NS;

      $basePath = ExampleTest::applicationBasePath();
      """
    And I have the following code in "tests/other.php"
      """
      <?php
      namespace NS;

      $name = 'other';
      $basePath = ExampleTest::applicationBasePath();
      """
    And I have the following code
      """
      final class ExampleTest extends TestCase
      {
          public static function applicationBasePath(): string
          {
              return __DIR__;
          }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type        | Message | Line |
      | CliOnlyCall | The method NS\\ExampleTest::applicationBasePath() only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first | 5 |
    And I see no other errors

  Scenario: A test suite directory with a wildcard marks the files of the matching directories
    Given I have the following code in "phpunit.xml"
      """
      <phpunit>
        <testsuites>
          <testsuite name="unit">
            <directory>tests/*/Feature</directory>
          </testsuite>
        </testsuites>
      </phpunit>
      """
    And I have the following code in "tests/Admin/Feature/helpers.php"
      """
      <?php
      namespace NS;

      $basePath = ExampleTest::applicationBasePath();
      """
    And I have the following code in "tests/Admin/Unit/helpers.php"
      """
      <?php
      namespace NS;

      $name = 'other';
      $basePath = ExampleTest::applicationBasePath();
      """
    And I have the following code
      """
      final class ExampleTest extends TestCase
      {
          public static function applicationBasePath(): string
          {
              return __DIR__;
          }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type        | Message | Line |
      | CliOnlyCall | The method NS\\ExampleTest::applicationBasePath() only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first | 5 |
    And I see no other errors

  Scenario: Without a phpunit.xml a file calling a test case is reported
    Given I have the following code in "tests/helpers.php"
      """
      <?php
      namespace NS;

      $basePath = ExampleTest::applicationBasePath();
      """
    And I have the following code
      """
      final class ExampleTest extends TestCase
      {
          public static function applicationBasePath(): string
          {
              return __DIR__;
          }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type        | Message | Line |
      | CliOnlyCall | The method NS\\ExampleTest::applicationBasePath() only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first | 4 |
    And I see no other errors

  Scenario: A test case implements an interface of the test suites
    Given I have the following code in "phpunit.xml"
      """
      <phpunit>
        <testsuites>
          <testsuite name="unit">
            <directory>tests</directory>
          </testsuite>
        </testsuites>
      </phpunit>
      """
    And I have the following code in "tests/AwardTestContract.php"
      """
      <?php
      namespace NS;

      interface AwardTestContract
      {
          public function testCanceledMemberKeepsAward(): void;
      }
      """
    And I have the following code
      """
      final class AwardTest extends TestCase implements AwardTestContract
      {
          #[\Override]
          public function testCanceledMemberKeepsAward(): void
          {
              $this->assertTrue(true);
          }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Code outside the test suites calling an interface of the test suites is reported
    Given I have the following code in "phpunit.xml"
      """
      <phpunit>
        <testsuites>
          <testsuite name="unit">
            <directory>tests</directory>
          </testsuite>
        </testsuites>
      </phpunit>
      """
    And I have the following code in "tests/AwardTestContract.php"
      """
      <?php
      namespace NS;

      interface AwardTestContract
      {
          public function testCanceledMemberKeepsAward(): void;
      }
      """
    And I have the following code
      """
      function runAwardTest(AwardTestContract $test): void
      {
          $test->testCanceledMemberKeepsAward();
      }
      """
    When I run Psalm
    Then I see these errors
      | Type        | Message | Line |
      | CliOnlyCall | The method NS\\AwardTestContract::testCanceledMemberKeepsAward() only runs from the command line (@psalm-cli-only), but this code may run outside of it: mark it @psalm-cli-only too, or check that PHP_SAPI === 'cli' first | 7 |
    And I see no other errors

  Scenario: Code outside the test suites calling an @api interface of the test suites is not reported
    Given I have the following code in "phpunit.xml"
      """
      <phpunit>
        <testsuites>
          <testsuite name="unit">
            <directory>tests</directory>
          </testsuite>
        </testsuites>
      </phpunit>
      """
    And I have the following code in "tests/AwardTestContract.php"
      """
      <?php
      namespace NS;

      /** @api */
      interface AwardTestContract
      {
          public function testCanceledMemberKeepsAward(): void;
      }
      """
    And I have the following code
      """
      function runAwardTest(AwardTestContract $test): void
      {
          $test->testCanceledMemberKeepsAward();
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Code calling an interface outside the test suites is not reported
    Given I have the following code in "phpunit.xml"
      """
      <phpunit>
        <testsuites>
          <testsuite name="unit">
            <directory>tests</directory>
          </testsuite>
        </testsuites>
      </phpunit>
      """
    And I have the following code in "src/AwardTestContract.php"
      """
      <?php
      namespace NS;

      interface AwardTestContract
      {
          public function testCanceledMemberKeepsAward(): void;
      }
      """
    And I have the following code
      """
      function runAwardTest(AwardTestContract $test): void
      {
          $test->testCanceledMemberKeepsAward();
      }
      """
    When I run Psalm
    Then I see no errors
