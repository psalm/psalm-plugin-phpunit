Feature: Dead code

  Background:
    Given PHPUnit identifies as version "12.0.0"

  Scenario: Referenced providers are not marked as unused
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase
      {
        /**
         * @return iterable<string,array{int}>
         * @psalm-pure
         */
        public static function provide() {
          yield "data set name" => [1];
        }
        /**
         * @return void
         */
        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int) {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Unreferenced providers are marked as unused
    Given I have the following code
      """
      final class MyTestCase extends TestCase
      {
        /**
         * @return iterable<string,array{int}>
         * @psalm-pure
         */
        public static function provide() {
          yield "data set name" => [1];
        }
        /**
         * @return void
         */
        public function testSomething(int $int) {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type                 | Message                                                |
      | PossiblyUnusedMethod | Cannot find any calls to method NS\MyTestCase::provide |
    And I see no other errors

  Scenario: Test method are never marked as unused
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase
      {
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }

        #[Attributes\Test]
        public function somethingElseWithAttribute(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Unreferenced non-test methods are marked as unused
    Given I have the following code
      """
      final class MyTestCase extends TestCase
      {
        /**
         * @return void
         */
        public function somethingElse(int $int) {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type                 | Message                                                      |
      | PossiblyUnusedMethod | Cannot find any calls to method NS\MyTestCase::somethingElse |
    And I see no other errors

  Scenario: A method whose name starts with Test is not a test and is marked as unused
    Given I have the following code
      """
      trait Imported
      {
        public function first(): void {}
        public function second(): void {}
      }

      abstract class BaseTestCase extends TestCase
      {
        use Imported {
          first as testFirst;
          second as TestSecond;
        }
      }

      final class MyTestCase extends BaseTestCase
      {
        public function TestNotRun(): void {}
        public function testRun(): void {}
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type                 | Message                                                  |
      | PossiblyUnusedMethod | Cannot find any calls to method NS\BaseTestCase::second   |
      | PossiblyUnusedMethod | Cannot find any calls to method NS\MyTestCase::TestNotRun |
    And I see no other errors

  Scenario: Unreferenced TestCase descendants are never marked as unused
    Given I have the following code
      """
      final class MyTestCase extends TestCase
      {
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Unreferenced non-test classes are marked as unused
    Given I have the following code
      """
      /** @psalm-pure */
      final class UtilityClass
      {
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type        | Message                             |
      | UnusedClass | Class NS\UtilityClass is never used |
    And I see no other errors

  Scenario: Test methods in traits are not marked as unused
    Given I have the following code
      """
      /** @psalm-immutable */
      trait MyTestTrait {
        /**
         * @return void
         * @psalm-capabilities read-props
         */
        public function testSomething() {}
      }
      final class MyTestCase extends TestCase {
        use MyTestTrait;
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Test methods marked with #[Test] in a trait are not marked as unused when the consuming class does not import the Test attribute
    Given I have the following code in "MyTestTrait.php"
      """
      <?php
      namespace NS;
      use PHPUnit\Framework\Attributes\Test;
      /** @psalm-immutable */
      trait MyTestTrait {
        /** @psalm-capabilities read-props */
        #[Test]
        public function itDoesSomething(): void {}
      }
      """
    And I have the following code in "code.php"
      """
      <?php
      namespace NS;
      use PHPUnit\Framework\TestCase;
      final class MyTestCase extends TestCase {
        use MyTestTrait;
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Test methods marked with a partially-imported #[Attributes\Test] in a trait are not marked as unused when the consuming class does not import the namespace
    Given I have the following code in "MyTestTrait.php"
      """
      <?php
      namespace NS;
      use PHPUnit\Framework\Attributes;
      /** @psalm-immutable */
      trait MyTestTrait {
        /** @psalm-capabilities read-props */
        #[Attributes\Test]
        public function itDoesSomething(): void {}
      }
      """
    And I have the following code in "code.php"
      """
      <?php
      namespace NS;
      use PHPUnit\Framework\TestCase;
      final class MyTestCase extends TestCase {
        use MyTestTrait;
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Test methods marked with an aliased #[Test] attribute in a trait are not marked as unused when the consuming class does not import the alias
    Given I have the following code in "MyTestTrait.php"
      """
      <?php
      namespace NS;
      use PHPUnit\Framework\Attributes\Test as PHPUnitTest;
      /** @psalm-immutable */
      trait MyTestTrait {
        /** @psalm-capabilities read-props */
        #[PHPUnitTest]
        public function itDoesSomething(): void {}
      }
      """
    And I have the following code in "code.php"
      """
      <?php
      namespace NS;
      use PHPUnit\Framework\TestCase;
      final class MyTestCase extends TestCase {
        use MyTestTrait;
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Test methods marked with a fully-qualified #[Test] attribute are not marked as unused
    Given I have the following code in "BaseTestCase.php"
      """
      <?php
      namespace NS;
      use PHPUnit\Framework\TestCase;
      abstract class BaseTestCase extends TestCase {}
      """
    And I have the following code in "code.php"
      """
      <?php
      namespace NS;
      final class MyTestCase extends BaseTestCase {
        /** @psalm-capabilities read-props */
        #[\PHPUnit\Framework\Attributes\Test]
        public function itDoesSomething(): void {}
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Inherited test methods are not marked as unused
    Given I have the following code
      """
      abstract class IntermediateTest extends TestCase {
        /**
         * @return void
         * @psalm-capabilities read-props
         */
        public function testSomething() {}
      }
      final class MyTestCase extends IntermediateTest {
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Data providers in traits are not marked as unused
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      /** @psalm-pure */
      trait MyTestTrait {
        /**
         * @return iterable<int,array{int}>
         * @psalm-pure
         */
        public static function provide() { return [[1]]; }
      }
      final class MyTestCase extends TestCase {
        use MyTestTrait;
        /**
         * @return void
         * @psalm-capabilities read-props
         */
        #[Attributes\DataProvider('provide')]
        public function testSomething(int $_i) {}
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Data providers in test case when test methods are in trait are not marked as unused
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      /** @psalm-immutable */
      trait MyTestTrait {
        /**
         * @return void
         * @psalm-capabilities read-props
         */
        #[Attributes\DataProvider('provide')]
        public function testSomething(int $_i) {}
      }
      final class MyTestCase extends TestCase {
        use MyTestTrait;
        /**
         * @return iterable<int,array{int}>
         * @psalm-pure
         */
        public static function provide() { return [[1]]; }
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Methods with a hook attribute are used by PHPUnit
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\After;
      use PHPUnit\Framework\Attributes\AfterClass;
      use PHPUnit\Framework\Attributes\Before;
      use PHPUnit\Framework\Attributes\BeforeClass;
      use PHPUnit\Framework\Attributes\PostCondition;
      use PHPUnit\Framework\Attributes\PreCondition;

      final class MyTestCase extends TestCase {
        #[BeforeClass]
        public static function prepareClass(): void {
          self::assertTrue(true);
        }

        #[AfterClass]
        public static function cleanUpClass(): void {
          self::assertTrue(true);
        }

        #[Before]
        public function prepare(): void {
          $this->assertTrue(true);
        }

        #[After]
        protected function cleanUp(): void {
          $this->assertTrue(true);
        }

        #[PreCondition]
        public function checkBefore(): void {
          $this->assertTrue(true);
        }

        #[PostCondition]
        public function checkAfter(): void {
          $this->assertTrue(true);
        }

        public function testSomething(): void {
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: A method with a hook docblock tag is unused
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @before
         */
        public function prepare(): void {
          $this->assertTrue(true);
        }

        public function testSomething(): void {
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type                    | Message                                                            |
      | IgnoredDocblockMetadata | PHPUnit 12 ignores the @before docblock tag, use #[Before] instead |
      | PossiblyUnusedMethod    | Cannot find any calls to method NS\MyTestCase::prepare             |
    And I see no other errors

  Scenario: A hook attribute of a method of a trait used by the test case is used by PHPUnit
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\Before;
      use PHPUnit\Framework\Attributes\BeforeClass;

      trait Prepares {
        #[BeforeClass]
        public static function prepareClass(): void {
          self::assertTrue(true);
        }

        #[Before]
        public function prepare(): void {
          $this->assertTrue(true);
        }
      }

      final class MyTestCase extends TestCase {
        use Prepares;

        public function testSomething(): void {
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: A non-static #[BeforeClass] method is not run by PHPUnit
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\BeforeClass;

      final class MyTestCase extends TestCase {
        #[BeforeClass]
        public function prepareClass(): void {
          $this->assertTrue(true);
        }

        public function testSomething(): void {
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type                 | Message                                                     |
      | PossiblyUnusedMethod | Cannot find any calls to method NS\MyTestCase::prepareClass |
    And I see no other errors

  Scenario: The code of the test suites isn't part of the API of a library
    Given the config marks all non-internal code as API
    And I have the following code in "phpunit.xml"
      """
      <phpunit>
        <testsuites>
          <testsuite name="unit">
            <directory>tests</directory>
          </testsuite>
        </testsuites>
      </phpunit>
      """
    And I have the following code in "tests/Helper.php"
      """
      <?php
      namespace NS\Tests;

      final class Helper
      {
        public function help(): void {}
      }
      """
    And I have the following code
      """
      final class Client
      {
        public function send(): void {}
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type        | Message                             |
      | UnusedClass | Class NS\Tests\Helper is never used |
    And I see no other errors

  Scenario: Test cases aren't part of the API of a library
    Given the config marks all non-internal code as API
    And I have the following code
      """
      final class MyTestCase extends TestCase
      {
        public function testSomething(): void
        {
          $this->assertTrue(true);
        }

        public function helper(): void {}
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type                 | Message                                               |
      | PossiblyUnusedMethod | Cannot find any calls to method NS\MyTestCase::helper |
    And I see no other errors

  Scenario: Abstract test cases outside the test suites stay part of the API of a library
    Given the config marks all non-internal code as API
    And I have the following code
      """
      abstract class KernelTestCase extends TestCase
      {
        public function bootKernel(): void {}
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Test cases of the global namespace stay part of the API of a library
    Given the config marks all non-internal code as API
    And I have the following code preamble
      """
      <?php
      use PHPUnit\Framework\TestCase;
      """
    And I have the following code
      """
      final class MyTestCase extends TestCase
      {
        public function testSomething(): void
        {
          $this->assertTrue(true);
        }

        public function helper(): void {}
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Files and wildcard directories of the test suites of phpunit.xml.dist aren't part of the API of a library
    Given the config marks all non-internal code as API
    And I have the following code in "phpunit.xml.dist"
      """
      <phpunit>
        <testsuites>
          <testsuite name="unit">
            <file>support/Helper.php</file>
            <directory>modules/*/tests</directory>
          </testsuite>
        </testsuites>
      </phpunit>
      """
    And I have the following code in "support/Helper.php"
      """
      <?php
      namespace NS\Support;

      final class Helper {}
      """
    And I have the following code in "modules/billing/tests/Fixture.php"
      """
      <?php
      namespace NS\Billing\Tests;

      final class Fixture {}
      """
    And I have the following code in "modules/billing/src/Invoice.php"
      """
      <?php
      namespace NS\Billing;

      final class Invoice {}
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type        | Message                                      |
      | UnusedClass | Class NS\Support\Helper is never used        |
      | UnusedClass | Class NS\Billing\Tests\Fixture is never used |
    And I see no other errors

  Scenario: Test cases marked @api stay part of the API of a library
    Given the config marks all non-internal code as API
    And I have the following code
      """
      /** @api */
      class LogTestCase extends TestCase
      {
        protected function getRecord(): void {}
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: A trait method imported under a test name is not marked as unused
    Given I have the following code
      """
      trait Checks {
        public function check(): void {
          $this->assertTrue(true);
        }
      }

      final class MyTestCase extends TestCase {
        use Checks {
          check as testCheck;
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: TestDox formatters are used by PHPUnit
    Given PHPUnit declares the TestDox formatter attributes
    And I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\Attributes\TestDoxFormatter;
      use PHPUnit\Framework\Attributes\TestDoxFormatterExternal;

      final class MyTestCase extends TestCase {
        /**
         * @return list<array{int}>
         * @psalm-pure
         */
        public static function amounts(): array {
          return [[1]];
        }

        #[DataProvider('amounts')]
        #[TestDoxFormatter('describe')]
        public function testOwnFormatter(int $cents): void {
          $this->assertSame(1, $cents);
        }

        /** @psalm-pure */
        public static function describe(int $cents): string {
          return 'amount ' . $cents;
        }

        #[DataProvider('amounts')]
        #[TestDoxFormatterExternal(Formatter::class, 'format')]
        public function testExternalFormatter(int $cents): void {
          $this->assertSame(1, $cents);
        }

        /** @psalm-pure */
        public static function unused(int $cents): string {
          return 'amount ' . $cents;
        }
      }

      /** @psalm-pure */
      final class Formatter {
        /** @psalm-pure */
        public static function format(int $cents): string {
          return 'amount ' . $cents;
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type                 | Message                                               |
      | PossiblyUnusedMethod | Cannot find any calls to method NS\MyTestCase::unused |
    And I see no other errors

  Scenario: A TestDox formatter of a trait used by the test case is used by PHPUnit
    Given PHPUnit declares the TestDox formatter attributes
    And I have the following code
      """
      use PHPUnit\Framework\Attributes\TestDoxFormatter;

      trait Describes {
        #[TestDoxFormatter('describe')]
        public function testSomething(): void {
          $this->assertTrue(true);
        }

        /** @psalm-pure */
        public static function describe(): string {
          return 'something';
        }
      }

      final class MyTestCase extends TestCase {
        use Describes;
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: The comparison method of assertObjectEquals is used by PHPUnit
    Given I have the following code
      """
      /** @psalm-immutable */
      final class Money {
        public function __construct(private int $cents) {}

        public function equals(self $other): bool {
          return $this->cents === $other->cents;
        }

        public function sameAs(self $other): bool {
          return $this->cents === $other->cents;
        }

        public function differs(self $other): bool {
          return $this->cents !== $other->cents;
        }

        public function matches(self $other): bool {
          return $this->cents === $other->cents;
        }

        public function unused(self $other): bool {
          return $this->cents === $other->cents;
        }
      }

      final class MyTestCase extends TestCase {
        public function testMoney(): void {
          self::assertObjectEquals(new Money(1), new Money(1));
          $this->assertObjectEquals(new Money(1), new Money(1), 'sameAs');
          self::assertObjectNotEquals(new Money(1), new Money(1), 'differs');
          self::assertThat(new Money(1), self::objectEquals(new Money(1), 'matches'));
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type                 | Message                                          |
      | PossiblyUnusedMethod | Cannot find any calls to method NS\Money::unused |
    And I see no other errors

  Scenario: The implementation of a comparison method declared by an interface is used by PHPUnit
    Given I have the following code
      """
      /** @psalm-immutable */
      interface Comparable {
        public function equals(self $other): bool;
      }

      /** @psalm-immutable */
      final class Money implements Comparable {
        #[\Override]
        public function equals(Comparable $other): bool {
          return $other === $this;
        }
      }

      final class MyTestCase extends TestCase {
        public function testMoney(): void {
          $this->compare(new Money());
        }

        private function compare(Comparable $money): void {
          self::assertObjectEquals($money, $money);
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Extensions of the PHPUnit configuration are used by PHPUnit
    Given I have the following code in "phpunit.xml"
      """
      <phpunit>
        <extensions>
          <bootstrap class="\NS\MyExtension"/>
        </extensions>
      </phpunit>
      """
    And I have the following code
      """
      use PHPUnit\Runner\Extension\Extension;
      use PHPUnit\Runner\Extension\Facade;
      use PHPUnit\Runner\Extension\ParameterCollection;
      use PHPUnit\TextUI\Configuration\Configuration;

      final class MyExtension implements Extension {
        private int $runs;

        public function __construct() {
          $this->runs = 0;
        }

        #[\Override]
        public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void {
          $this->runs++;
          echo $this->runs;
        }

        public function unused(): void {
          echo 'unused';
        }
      }

      final class OtherExtension implements Extension {
        #[\Override]
        public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void {
          echo 'other';
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type                 | Message                                                |
      | PossiblyUnusedMethod | Cannot find any calls to method NS\MyExtension::unused |
      | UnusedClass          | Class NS\OtherExtension is never used                  |
    And I see no other errors
