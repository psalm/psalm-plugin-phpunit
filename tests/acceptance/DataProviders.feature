Feature: Data providers

  Background:
    Given PHPUnit identifies as version "12.0.0"

  Scenario: Missing data provider is reported
    Given I have the following code
    """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase
      {
        /**
         * @param mixed $int
         * @return void
         */
        #[Attributes\DataProvider('provide')]
        public function testSomething($int) {
          $this->assertEquals(1, $int);
        }
      }
    """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                               |
      | UndefinedMethod | Provider method NS\MyTestCase::provide is not defined |
    And I see no other errors

  Scenario: Missing #[DataProvider] is reported on the line of its own attribute
    Given I have the following code
    """
      final class MyTestCase extends TestCase
      {
        #[\PHPUnit\Framework\Attributes\DataProvider('first')]
        #[\PHPUnit\Framework\Attributes\DataProvider('second')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
    """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                            | Line |
      | UndefinedMethod | Provider method NS\MyTestCase::first is not defined  | 7    |
      | UndefinedMethod | Provider method NS\MyTestCase::second is not defined | 8    |
    And I see no other errors

  Scenario: Invalid iterable data provider is reported
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase
      {
        /**
         * @return iterable<int,int>
         * @psalm-pure
         */
        public static function provide() {
          yield 1;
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
    When I run Psalm
    Then I see these errors
      | Type              | Message                                                                                         |
      | InvalidReturnType | Providers must return iterable<array-key, array<array-key, mixed>>, iterable[pure]<int, int> provided |
    And I see no other errors

  Scenario: Valid iterable #[DataProvider] is allowed
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase
      {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public static function provide() {
          yield [1];
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Non-static #[DataProvider] is reported
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase
      {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public function provide() {
          yield [1];
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                     |
      | InvalidDataProvider | Data provider method NS\MyTestCase::provide must be static |
    And I see no other errors

  Scenario: Non-public #[DataProvider] is reported
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase
      {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        private static function provide() {
          yield [1];
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                     |
      | InvalidDataProvider | Data provider method NS\MyTestCase::provide must be public |
    And I see no other errors

  Scenario: Non-public non-static data provider is reported for both
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase
      {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        protected function provide() {
          yield [1];
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                     |
      | InvalidDataProvider | Data provider method NS\MyTestCase::provide must be public |
      | InvalidDataProvider | Data provider method NS\MyTestCase::provide must be static |
    And I see no other errors

  Scenario: #[DataProvider] naming another class is reported, as PHPUnit looks it up on the test class
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      /** @psalm-pure */
      final class External {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public static function provide() {
          yield [1];
        }
      }

      final class MyTestCase extends TestCase {
        #[Attributes\DataProvider('External::provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                         |
      | UndefinedMethod | Provider method NS\MyTestCase::External::provide is not defined |
    And I see no other errors

  Scenario: #[DataProvider] naming another class is reported even if the test class has a method named like the class
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public static function External() {
          yield [1];
        }

        #[Attributes\DataProvider('External::provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                         |
      | UndefinedMethod | Provider method NS\MyTestCase::External::provide is not defined |
    And I see no other errors

  Scenario: Data provider made public by a trait adaptation is allowed
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      /** @psalm-pure */
      trait Provides {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        protected static function provide() {
          yield [1];
        }
      }

      final class MyTestCase extends TestCase {
        use Provides {
          provide as public;
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Data provider made non-public by a trait adaptation is reported
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      /** @psalm-pure */
      trait Provides {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public static function provide() {
          yield [1];
        }
      }

      final class MyTestCase extends TestCase {
        use Provides {
          provide as protected;
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                     |
      | InvalidDataProvider | Data provider method NS\MyTestCase::provide must be public |
    And I see no other errors

  Scenario: Abstract data provider is checked in the implementing class
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        abstract protected static function provide();

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class MyTestCase extends BaseTestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        #[\Override]
        public static function provide() {
          yield [1];
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Non-static implementation of an abstract #[DataProvider] is reported
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        abstract public function provide();

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class MyTestCase extends BaseTestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        #[\Override]
        public function provide() {
          yield [1];
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                     |
      | InvalidDataProvider | Data provider method NS\MyTestCase::provide must be static |
    And I see no other errors

  Scenario: Non-public implementation of an abstract #[DataProvider] is reported
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        abstract protected static function provide();

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class MyTestCase extends BaseTestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        #[\Override]
        protected static function provide() {
          yield [1];
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                     |
      | InvalidDataProvider | Data provider method NS\MyTestCase::provide must be public |
    And I see no other errors

  Scenario: Static implementation of an abstract data provider is not reported
    Given I have the following code
      """
      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        abstract public static function provide();

        #[\PHPUnit\Framework\Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class MyTestCase extends BaseTestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        #[\Override]
        public static function provide() {
          yield [1];
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Invalid implementation of an abstract data provider is reported for both the inherited and the own test
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        abstract public function provide();

        #[Attributes\DataProvider('provide')]
        public function testInherited(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class MyTestCase extends BaseTestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        #[\Override]
        public function provide() {
          yield [1];
        }

        #[Attributes\DataProvider('provide')]
        public function testOwn(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                     | Line |
      | InvalidDataProvider | Data provider method NS\MyTestCase::provide must be static | 26   |
      | InvalidDataProvider | Data provider method NS\MyTestCase::provide must be static | 30   |
    And I see no other errors

  Scenario: Invalid implementation of an abstract data provider is reported once for a deeper subclass
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        abstract public function provide();

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      abstract class MiddleTestCase extends BaseTestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        #[\Override]
        public function provide() {
          yield [1];
        }
      }

      final class MyTestCase extends MiddleTestCase {}

      final class OtherTestCase extends MiddleTestCase {}
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                         |
      | InvalidDataProvider | Data provider method NS\MiddleTestCase::provide must be static |
    And I see no other errors

  Scenario: Invalid implementation of an abstract data provider can be suppressed on the provider
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        abstract public function provide();

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class MyTestCase extends BaseTestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         * @psalm-suppress InvalidDataProvider
         */
        #[\Override]
        public function provide() {
          yield [1];
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Invalid implementation of an abstract data provider can be suppressed on the test class
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        abstract public function provide();

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      /**
       * @psalm-suppress InvalidDataProvider
       */
      final class MyTestCase extends BaseTestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        #[\Override]
        public function provide() {
          yield [1];
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Non-static data provider of an inherited test is reported once
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public function provide() {
          yield [1];
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class MyTestCase extends BaseTestCase {}
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                       |
      | InvalidDataProvider | Data provider method NS\BaseTestCase::provide must be static |
    And I see no other errors

  Scenario: Non-static trait implementation of an abstract data provider is reported
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        abstract public function provide();

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      /** @psalm-pure */
      trait Provides {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public function provide() {
          yield [1];
        }
      }

      final class MyTestCase extends BaseTestCase {
        use Provides;
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                     |
      | InvalidDataProvider | Data provider method NS\MyTestCase::provide must be static |
    And I see no other errors

  Scenario: Non-static trait implementation of an abstract data provider can be suppressed on the test class
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        abstract public function provide();

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      /** @psalm-pure */
      trait Provides {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public function provide() {
          yield [1];
        }
      }

      /**
       * @psalm-suppress InvalidDataProvider
       */
      final class MyTestCase extends BaseTestCase {
        use Provides;
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Invalid data provider can be suppressed on the test method
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase
      {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public function provide() {
          yield [1];
        }

        /**
         * @psalm-suppress InvalidDataProvider
         */
        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Invalid data provider can be suppressed on the test class
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      /**
       * @psalm-suppress InvalidDataProvider
       */
      final class MyTestCase extends TestCase
      {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public function provide() {
          yield [1];
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Invalid data provider of a trait test can be suppressed on the trait method
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      /** @psalm-immutable */
      trait MyTestTrait {
        /**
         * @return void
         * @psalm-suppress InvalidDataProvider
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
        public function provide() { return [[1]]; }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Multiple valid iterable #[DataProvider] are allowed, and all are used
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase
      {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public static function provider1() {
          yield [1];
        }

        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public static function provider2() {
          yield [1];
        }

        #[\PHPUnit\Framework\Attributes\DataProvider('provider1')]
        #[\PHPUnit\Framework\Attributes\DataProvider('provider2')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Multiple valid iterable #[DataProvider]s are allowed, and all are used
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase
      {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public static function provider1() {
          yield [1];
        }

        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public static function provider2() {
          yield [1];
        }

        #[Attributes\DataProvider('provider1')]
        #[Attributes\DataProvider('provider2')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see no errors

  Scenario: Renamed imported test methods are validated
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
        public function foo(int $_i) {}
      }
      final class MyTestCase extends TestCase {
        use MyTestTrait { foo as testAnything; }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                               |
      | UndefinedMethod | Provider method NS\MyTestCase::provide is not defined |
    And I see no other errors

  Scenario: Test methods and providers in trait used by a test case are validated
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
        public function testSomething(string $_p) {}
        /**
         * @return iterable<int,int[]>
         * @psalm-pure
         */
        public static function provide() { return [[1]]; }
      }

      final class MyTestCase extends TestCase {
        use MyTestTrait;
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                                                                                                     |
      | InvalidArgument | Argument 1 of NS\MyTestCase::testSomething expects string, int provided by NS\MyTestTrait::provide():(iterable<int, array<array-key, int>>) |
    And I see no other errors

  Scenario: Missing data provider can be suppressed on the test method
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      final class MyTestCase extends TestCase {
        /**
         * @psalm-suppress UndefinedMethod
         */
        #[DataProvider('provideCents')]
        public function testCents(int $cents): void {
          $this->assertSame(100, $cents);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: The data provider of a private test-named method is not checked
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      final class MyTestCase extends TestCase
      {
        /**
         * @return list<array{int}>
         * @psalm-pure
         */
        public static function ints(): array {
          return [[1]];
        }

        #[DataProvider('ints')]
        private function testHelper(string $s): void {
          $this->assertSame('a', $s);
        }

        public function testUses(): void {
          $this->testHelper('a');
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: The data provider of a protected method marked with #[Test] is not checked
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\Attributes\Test;

      final class MyTestCase extends TestCase
      {
        #[Test]
        #[DataProvider('missing')]
        protected function helper(string $s): void {
          $this->assertSame('a', $s);
        }

        public function testUses(): void {
          $this->helper('a');
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: The provider of an inherited protected test-named method is not checked against the child's provider
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      abstract class BaseTestCase extends TestCase
      {
        /**
         * @return iterable<int, array<int, int>>
         * @psalm-pure
         */
        abstract public function provide();

        #[DataProvider('provide')]
        protected function testHelper(int $int): void {
          $this->assertSame(1, $int);
        }

        public function testUses(): void {
          $this->testHelper(1);
        }
      }

      final class MyTestCase extends BaseTestCase
      {
        /**
         * @return iterable<int, array<int, int>>
         * @psalm-pure
         */
        #[\Override]
        public function provide() {
          yield [1];
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: The data provider of a trait test method imported as protected is not checked
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      trait HelperTrait
      {
        #[DataProvider('missing')]
        public function testHelper(string $s): void {
          $this->assertSame('a', $s);
        }
      }

      final class MyTestCase extends TestCase
      {
        use HelperTrait {
          testHelper as protected;
        }

        public function testUses(): void {
          $this->testHelper('a');
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A trait test method imported as public by an abstract parent is checked in a child
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      trait HelperTrait
      {
        #[DataProvider('provide')]
        protected function testHelper(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      abstract class BaseTestCase extends TestCase
      {
        use HelperTrait {
          testHelper as public;
        }

        /**
         * @return iterable<int, array<int, int>>
         * @psalm-pure
         */
        abstract public function provide();
      }

      final class MyTestCase extends BaseTestCase
      {
        /**
         * @return iterable<int, array<int, int>>
         * @psalm-pure
         */
        #[\Override]
        public function provide() {
          yield [1];
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                     |
      | InvalidDataProvider | Data provider method NS\MyTestCase::provide must be static |
    And I see no other errors

  Scenario: A public test of the class replaces a trait method imported as protected
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      trait HelperTrait
      {
        public function testSomething(): void {
          $this->assertSame(1, 1);
        }
      }

      final class MyTestCase extends TestCase
      {
        use HelperTrait {
          testSomething as protected;
        }

        #[DataProvider('missing')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                               |
      | UndefinedMethod | Provider method NS\MyTestCase::missing is not defined |
    And I see no other errors

  Scenario: An unused private test-named method is not marked as used by PHPUnit
    Given I have the following code
      """
      final class MyTestCase extends TestCase
      {
        private function testHelper(): void {
          $this->assertSame(1, 1);
        }

        public function testSomething(): void {
          $this->assertSame(1, 1);
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type         | Message |
      | UnusedMethod | Cannot find any calls to private method NS\MyTestCase::testHelper |
    And I see no other errors

  Scenario: A trait test imported as protected is checked under the public name it is also imported with
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\Attributes\Test;

      trait HelperTrait
      {
        #[Test]
        #[DataProvider('provide')]
        public function check(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class MyTestCase extends TestCase
      {
        use HelperTrait {
          check as protected;
          check as public verify;
        }

        /**
         * @return iterable<int, array{string}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield ['a'];
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                                                                                              |
      | InvalidArgument | Argument 1 of NS\HelperTrait::check expects int, string provided by NS\MyTestCase::provide():(iterable[pure]<int, list{string}>) |
    And I see no other errors

  Scenario: Invalid implementation of an abstract data provider of an inherited #[Test] method is reported
    Given I have the following code
      """
      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        abstract public function provide();

        #[\PHPUnit\Framework\Attributes\Test]
        #[\PHPUnit\Framework\Attributes\DataProvider('provide')]
        public function check(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class MyTestCase extends BaseTestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        #[\Override]
        public function provide() {
          yield [1];
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                     |
      | InvalidDataProvider | Data provider method NS\MyTestCase::provide must be static |
    And I see no other errors

  Scenario: Invalid implementation of an abstract data provider of an inherited #[Test] method is reported when only the file of the subclass is analysed
    Given I have the following code in "BaseTestCase.php"
      """
      <?php
      namespace NS;

      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\Attributes\Test;
      use PHPUnit\Framework\TestCase;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        abstract public function provide();

        #[Test]
        #[DataProvider('provide')]
        public function check(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    And I have the following code in "test.php"
      """
      <?php
      namespace NS;

      final class MyTestCase extends BaseTestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        #[\Override]
        public function provide() {
          yield [1];
        }
      }
      """
    And I have the following code in "autoload.php"
      """
      <?php
      spl_autoload_register(function(string $class) {
          if ($class === 'NS\\BaseTestCase') {
              /** @psalm-suppress UnresolvableInclude */
              include __DIR__ . '/BaseTestCase.php';
          }
      });
      """
    And the config uses the autoloader "autoload.php"
    When I run Psalm on "test.php"
    Then I see these errors
      | Type                | Message                                                     |
      | InvalidDataProvider | Data provider method NS\MyTestCase::provide must be static |
    And I see no other errors

  Scenario: Datasets of implementations of an abstract data provider are checked for the inherited test
    Given PHPUnit identifies as version "12.2.0"
    And I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return array<array<mixed>>
         * @psalm-pure
         */
        abstract public static function amounts(): array;

        #[DataProvider('amounts')]
        public function testAmount(int $cents): void {}
      }

      final class WrongTestCase extends BaseTestCase {
        /**
         * @return list<array{string}>
         * @psalm-pure
         */
        #[\Override]
        public static function amounts(): array {
          return [['100']];
        }
      }

      final class SurplusTestCase extends BaseTestCase {
        /**
         * @return list<array{int, int}>
         * @psalm-pure
         */
        #[\Override]
        public static function amounts(): array {
          return [[100, 1]];
        }
      }

      final class MissingTestCase extends BaseTestCase {
        /**
         * @return list<array{}>
         * @psalm-pure
         */
        #[\Override]
        public static function amounts(): array {
          return [[]];
        }
      }

      final class EmptyTestCase extends BaseTestCase {
        /**
         * @return array{}
         * @psalm-pure
         */
        #[\Override]
        public static function amounts(): array {
          return [];
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                                                                                                                      |
      | MixedArgument       | Argument 1 of NS\BaseTestCase::testAmount cannot be mixed, expecting int provided by NS\BaseTestCase::amounts():(array<array-key, array<array-key, mixed>>)  |
      | InvalidArgument     | Argument 1 of NS\WrongTestCase::testAmount expects int, string provided by NS\WrongTestCase::amounts():(list<list{string}>)                                 |
      | TooManyArguments    | Too many arguments for NS\SurplusTestCase::testAmount - expecting 1 but saw 2 provided by NS\SurplusTestCase::amounts():(list<list{int, int}>)               |
      | TooFewArguments     | Too few arguments for NS\MissingTestCase::testAmount - expecting at least 1, but saw 0 provided by NS\MissingTestCase::amounts():(list<array<never, never>>) |
      | InvalidDataProvider | NS\EmptyTestCase::amounts() provides no datasets for NS\EmptyTestCase::testAmount                                                                            |
    And I see no other errors

  Scenario: An overriding data provider of an inherited test is checked once, in the class declaring it
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return array<array<mixed>>
         * @psalm-pure
         */
        abstract public static function amounts(): array;

        #[DataProvider('amounts')]
        public function testAmount(int $cents): void {}
      }

      abstract class MiddleTestCase extends BaseTestCase {
        /**
         * @return list<array{string}>
         * @psalm-pure
         */
        #[\Override]
        public static function amounts(): array {
          return [['100']];
        }
      }

      final class MyTestCase extends MiddleTestCase {}

      final class OtherTestCase extends MiddleTestCase {}
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                                                                                                                     |
      | MixedArgument   | Argument 1 of NS\BaseTestCase::testAmount cannot be mixed, expecting int provided by NS\BaseTestCase::amounts():(array<array-key, array<array-key, mixed>>) |
      | InvalidArgument | Argument 1 of NS\MiddleTestCase::testAmount expects int, string provided by NS\MiddleTestCase::amounts():(list<list{string}>)                              |
    And I see no other errors

  Scenario: The body of an implementation inheriting a mixed @return type is checked for the inherited test
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return array<array<mixed>>
         * @psalm-pure
         */
        abstract public static function amounts(): array;

        #[DataProvider('amounts')]
        public function testAmount(int $cents): void {}
      }

      final class MyTestCase extends BaseTestCase {
        /** @psalm-pure */
        #[\Override]
        public static function amounts(): array {
          return [['100']];
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                                                                                                                     |
      | MixedArgument   | Argument 1 of NS\BaseTestCase::testAmount cannot be mixed, expecting int provided by NS\BaseTestCase::amounts():(array<array-key, array<array-key, mixed>>) |
      | InvalidArgument | Argument 1 of NS\MyTestCase::testAmount expects int, '100' provided by NS\MyTestCase::amounts():(array{0: list{'100'}})                                     |
    And I see no other errors

  Scenario: An implementation inheriting a @return type without mixed is reported only for the contract
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return list<array{string}>
         * @psalm-pure
         */
        abstract public static function amounts(): array;

        #[DataProvider('amounts')]
        public function testAmount(int $cents): void {}
      }

      final class MyTestCase extends BaseTestCase {
        /** @psalm-pure */
        #[\Override]
        public static function amounts(): array {
          return [['100']];
        }
      }

      final class OtherTestCase extends BaseTestCase {
        /** @psalm-pure */
        #[\Override]
        public static function amounts(): array {
          return [['100']];
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                                                                                   |
      | InvalidArgument | Argument 1 of NS\BaseTestCase::testAmount expects int, string provided by NS\BaseTestCase::amounts():(list<list{string}>) |
    And I see no other errors

  Scenario: The flags of an inherited #[DataProvider] apply to the implementation
    Given PHPUnit identifies as version "13.2.0"
    And PHPUnit declares the DataProvider flags
    And I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return array<array<int>>
         * @psalm-pure
         */
        abstract public static function amounts(): array;

        /**
         * @return array<array<int>>
         * @psalm-pure
         */
        abstract public static function none(): array;

        #[DataProvider('amounts', false)]
        public function testUnvalidated(int $cents): void {}

        #[DataProvider('amounts')]
        public function testAmount(int $cents): void {}

        #[DataProvider('none', true, true)]
        public function testSkipped(int $cents): void {}

        #[DataProvider('none')]
        public function testNone(int $cents): void {}
      }

      final class MyTestCase extends BaseTestCase {
        /**
         * @return list<array{int, int}>
         * @psalm-pure
         */
        #[\Override]
        public static function amounts(): array {
          return [[100, 1]];
        }

        /**
         * @return array{}
         * @psalm-pure
         */
        #[\Override]
        public static function none(): array {
          return [];
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                                                                                              |
      | TooManyArguments    | Too many arguments for NS\MyTestCase::testAmount - expecting 1 but saw 2 provided by NS\MyTestCase::amounts():(list<list{int, int}>) |
      | InvalidDataProvider | NS\MyTestCase::none() provides no datasets for NS\MyTestCase::testNone                                                               |
    And I see no other errors

  Scenario: Datasets of an inherited test are checked when only the file of the subclass is analysed
    Given I have the following code in "BaseTestCase.php"
      """
      <?php
      namespace NS;

      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\TestCase;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return array<array<mixed>>
         * @psalm-pure
         */
        abstract public static function amounts(): array;

        #[DataProvider('amounts')]
        public function testAmount(int $cents): void {}
      }
      """
    And I have the following code in "test.php"
      """
      <?php
      namespace NS;

      final class MyTestCase extends BaseTestCase {
        /**
         * @return list<array{string}>
         * @psalm-pure
         */
        #[\Override]
        public static function amounts(): array {
          return [['100']];
        }
      }
      """
    And I have the following code in "autoload.php"
      """
      <?php
      spl_autoload_register(function(string $class) {
          if ($class === 'NS\\BaseTestCase') {
              /** @psalm-suppress UnresolvableInclude */
              include __DIR__ . '/BaseTestCase.php';
          }
      });
      """
    And the config uses the autoloader "autoload.php"
    When I run Psalm on "test.php"
    Then I see these errors
      | Type            | Message                                                                                                                |
      | InvalidArgument | Argument 1 of NS\MyTestCase::testAmount expects int, string provided by NS\MyTestCase::amounts():(list<list{string}>) |
    And I see no other errors

  Scenario: An implementation with a different but still mixed @return type is not reported again
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<array<mixed>>
         * @psalm-pure
         */
        abstract public static function amounts(): iterable;

        #[DataProvider('amounts')]
        public function testAmount(int $cents): void {}
      }

      final class MyTestCase extends BaseTestCase {
        /**
         * @return array<string, array<mixed>>
         * @psalm-pure
         */
        #[\Override]
        public static function amounts(): array {
          return ['one' => [1]];
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type          | Message                                                                                                                                                    |
      | MixedArgument | Argument 1 of NS\BaseTestCase::testAmount cannot be mixed, expecting int provided by NS\BaseTestCase::amounts():(iterable<mixed, array<array-key, mixed>>) |
    And I see no other errors

  Scenario: The templates of a generic test case are replaced in an inherited test
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      /** @template T */
      abstract class BaseTestCase extends TestCase {
        /**
         * @return list<array{T}>
         * @psalm-pure
         */
        abstract public static function amounts(): array;

        /** @param T $cents */
        #[DataProvider('amounts')]
        public function testAmount($cents): void {}
      }

      /** @extends BaseTestCase<int> */
      final class MyTestCase extends BaseTestCase {
        /**
         * @return list<array{int}>
         * @psalm-pure
         */
        #[\Override]
        public static function amounts(): array {
          return [[100]];
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: The value of a dependency is passed to an inherited test with an implemented data provider
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\Attributes\Depends;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return array<array<int>>
         * @psalm-pure
         */
        abstract public static function amounts(): array;

        public function testCurrency(): string {
          return 'EUR';
        }

        #[Depends('testCurrency')]
        #[DataProvider('amounts')]
        public function testAmount(int $cents, string $currency): void {}
      }

      final class MyTestCase extends BaseTestCase {
        /**
         * @return list<array{int}>
         * @psalm-pure
         */
        #[\Override]
        public static function amounts(): array {
          return [[100]];
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: The signature of an implemented provider is checked for a test with a dependency or in a generic test case
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\Attributes\Depends;

      /** @template T */
      abstract class GenericTestCase extends TestCase {
        /** @return list<array{T}> */
        abstract public function amounts(): array;

        /** @param T $cents */
        #[DataProvider('amounts')]
        public function testAmount($cents): void {}
      }

      /** @extends GenericTestCase<int> */
      final class MyGenericTestCase extends GenericTestCase {
        /** @return list<array{int}> */
        #[\Override]
        public function amounts(): array {
          return [[100]];
        }
      }

      abstract class DependingTestCase extends TestCase {
        /** @return list<array{int}> */
        abstract public function amounts(): array;

        public function testCurrency(): string {
          return 'EUR';
        }

        #[Depends('testCurrency')]
        #[DataProvider('amounts')]
        public function testAmount(int $cents, string $currency): void {}
      }

      final class MyDependingTestCase extends DependingTestCase {
        /** @return list<array{int}> */
        #[\Override]
        public function amounts(): array {
          return [[100]];
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                              |
      | InvalidDataProvider | Data provider method NS\MyGenericTestCase::amounts must be static   |
      | InvalidDataProvider | Data provider method NS\MyDependingTestCase::amounts must be static |
    And I see no other errors

  Scenario: The datasets of a trait implementing a data provider are checked for the inherited test
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return array<array<mixed>>
         * @psalm-pure
         */
        abstract public static function amounts(): array;

        /** @psalm-suppress MixedArgument */
        #[DataProvider('amounts')]
        public function testAmount(int $cents): void {}
      }

      trait Declared {
        /**
         * @return list<array{string}>
         * @psalm-pure
         */
        public static function amounts(): array {
          return [['100']];
        }
      }

      trait Inferred {
        /** @psalm-pure */
        public static function amounts(): array {
          return [['100']];
        }
      }

      final class DeclaredTestCase extends BaseTestCase {
        use Declared;
      }

      final class InferredTestCase extends BaseTestCase {
        use Inferred;
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                                                                                     |
      | InvalidArgument | Argument 1 of NS\DeclaredTestCase::testAmount expects int, string provided by NS\Declared::amounts():(list<list{string}>) |
      | InvalidArgument | Argument 1 of NS\InferredTestCase::testAmount expects int, '100' provided by NS\Inferred::amounts():(array{0: list{'100'}}) |
    And I see no other errors

  Scenario: An inherited test with another provider is not reported for one empty implementation
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return array<array<int>>
         * @psalm-pure
         */
        abstract public static function amounts(): array;

        /**
         * @return list<array{int}>
         * @psalm-pure
         */
        public static function fixed(): array {
          return [[1]];
        }

        #[DataProvider('fixed')]
        #[DataProvider('amounts')]
        public function testAmount(int $cents): void {}
      }

      final class MyTestCase extends BaseTestCase {
        /**
         * @return array{}
         * @psalm-pure
         */
        #[\Override]
        public static function amounts(): array {
          return [];
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: An issue of an inherited test can be suppressed on the overriding data provider
    Given PHPUnit identifies as version "12.2.0"
    And I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return array<array<int>>
         * @psalm-pure
         */
        abstract public static function amounts(): array;

        #[DataProvider('amounts')]
        public function testAmount(int $cents): void {}
      }

      final class MyTestCase extends BaseTestCase {
        /**
         * @return list<array{int, int}>
         * @psalm-pure
         * @psalm-suppress TooManyArguments
         */
        #[\Override]
        public static function amounts(): array {
          return [[100, 1]];
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A test is reported when all of its providers are empty
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      final class MyTestCase extends TestCase {
        /**
         * @return array{}
         * @psalm-pure
         */
        public static function none(): array {
          return [];
        }

        /**
         * @return list<array{int}>
         * @psalm-pure
         */
        public static function some(): array {
          return [[1]];
        }

        /** @psalm-pure */
        public static function alsoNone(): array {
          return [];
        }

        #[DataProvider('none')]
        #[DataProvider('alsoNone')]
        public function testNone(int $value): void {
          $this->assertSame(1, $value);
        }

        #[DataProvider('none')]
        #[DataProvider('some')]
        public function testSome(int $value): void {
          $this->assertSame(1, $value);
        }

        #[DataProvider('none')]
        #[DataProvider(self::class)]
        public function testUnreadable(int $value): void {
          $this->assertSame(1, $value);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message | Line |
      | InvalidDataProvider | NS\MyTestCase::none() provides no datasets for NS\MyTestCase::testNone | 29 |
    And I see no other errors

  Scenario: An empty provider with skipWhenEmpty: true skips the test
    Given PHPUnit identifies as version "13.2.0"
    And PHPUnit declares the DataProvider flags
    And I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      final class MyTestCase extends TestCase {
        /**
         * @return array{}
         * @psalm-pure
         */
        public static function none(): array {
          return [];
        }

        #[DataProvider('none', true, true)]
        public function testSkipped(int $value): void {
          $this->assertSame(1, $value);
        }

        #[DataProvider('none', true, false)]
        public function testNotSkipped(int $value): void {
          $this->assertSame(1, $value);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message |
      | InvalidDataProvider | NS\MyTestCase::none() provides no datasets for NS\MyTestCase::testNotSkipped |
    And I see no other errors

  Scenario: An abstract test case may have an empty provider for its subclasses to override
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return list<array{int}>
         * @psalm-pure
         */
        public static function provide(): array {
          return [];
        }

        #[DataProvider('provide')]
        public function testSomething(int $value): void {
          $this->assertSame(1, $value);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: The @return datasets of an empty provider are not checked
    Given PHPUnit identifies as version "13.2.0"
    And PHPUnit declares the DataProvider flags
    And I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      final class MyTestCase extends TestCase {
        /**
         * @return list<array{int, int}>
         * @psalm-pure
         */
        public static function pairs(): array {
          return [];
        }

        #[DataProvider('pairs', true, true)]
        public function testSkipped(int $value): void {
          $this->assertSame(1, $value);
        }

        #[DataProvider('pairs')]
        public function testNotSkipped(int $value): void {
          $this->assertSame(1, $value);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message |
      | InvalidDataProvider | NS\MyTestCase::pairs() provides no datasets for NS\MyTestCase::testNotSkipped |
    And I see no other errors

  Scenario: InvalidDataProvider for an empty provider can be suppressed on the test method
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      final class MyTestCase extends TestCase {
        /** @psalm-pure */
        public static function none(): array {
          return [];
        }

        /**
         * @psalm-suppress InvalidDataProvider
         */
        #[DataProvider('none')]
        public function testSomething(int $value): void {
          $this->assertSame(1, $value);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A skipWhenEmpty flag that is not a literal is assumed true
    Given PHPUnit identifies as version "13.2.0"
    And PHPUnit declares the DataProvider flags
    And I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      final class MyTestCase extends TestCase {
        private const SKIP = true;

        /** @psalm-pure */
        public static function none(): array {
          return [];
        }

        #[DataProvider('none', true, self::SKIP)]
        public function testSomething(int $value): void {
          $this->assertSame(1, $value);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Psalter makes data providers public static
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      final class Order {
        public function total(): int {
          return 1;
        }
      }

      final class MyTestCase extends TestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public function instance(): iterable {
          yield [1];
        }

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        #[\Deprecated('a private function')]
        private function privateInstance(): iterable {
          yield [self::one()];
        }

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        final protected static function protectedStatic(): iterable {
          yield [1];
        }

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        function noVisibility(): iterable {
          yield [count([Order::class, 'total'])];
        }

        /** @psalm-pure */
        private static function one(): int {
          return 1;
        }

        #[DataProvider('instance')]
        #[DataProvider('privateInstance')]
        #[DataProvider('protectedStatic')]
        #[DataProvider('noVisibility')]
        public function testFirst(int $int): void {
          $this->assertGreaterThan(0, $int);
        }

        #[DataProvider('instance')]
        #[DataProvider('privateInstance')]
        public function testSecond(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalter with the issues "InvalidDataProvider"
    Then the code is
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      final class Order {
        public function total(): int {
          return 1;
        }
      }

      final class MyTestCase extends TestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public static function instance(): iterable {
          yield [1];
        }

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        #[\Deprecated('a private function')]
        public static function privateInstance(): iterable {
          yield [self::one()];
        }

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        final public static function protectedStatic(): iterable {
          yield [1];
        }

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        static function noVisibility(): iterable {
          yield [count([Order::class, 'total'])];
        }

        /** @psalm-pure */
        private static function one(): int {
          return 1;
        }

        #[DataProvider('instance')]
        #[DataProvider('privateInstance')]
        #[DataProvider('protectedStatic')]
        #[DataProvider('noVisibility')]
        public function testFirst(int $int): void {
          $this->assertGreaterThan(0, $int);
        }

        #[DataProvider('instance')]
        #[DataProvider('privateInstance')]
        public function testSecond(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Psalter fixes the data providers of a parent and of another class in their own file
    Given I have the following code in "shared.php"
      """
      <?php
      namespace NS;

      abstract class BaseTestCase extends \PHPUnit\Framework\TestCase {
        protected function ofParent(): array {
          return [[1]];
        }
      }

      final class External {
        private function ofExternal(): array {
          return [[1]];
        }
      }
      """
    And I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\Attributes\DataProviderExternal;

      final class FirstTestCase extends BaseTestCase {
        #[DataProvider('ofParent')]
        #[DataProviderExternal(External::class, 'ofExternal')]
        public function testFirst(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class SecondTestCase extends BaseTestCase {
        #[DataProvider('ofParent')]
        #[DataProviderExternal(External::class, 'ofExternal')]
        public function testSecond(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalter with the issues "InvalidDataProvider"
    Then the code is
      """
      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\Attributes\DataProviderExternal;

      final class FirstTestCase extends BaseTestCase {
        #[DataProvider('ofParent')]
        #[DataProviderExternal(External::class, 'ofExternal')]
        public function testFirst(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class SecondTestCase extends BaseTestCase {
        #[DataProvider('ofParent')]
        #[DataProviderExternal(External::class, 'ofExternal')]
        public function testSecond(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    And the code in "shared.php" is
      """
      <?php
      namespace NS;

      abstract class BaseTestCase extends \PHPUnit\Framework\TestCase {
        public static function ofParent(): array {
          return [[1]];
        }
      }

      final class External {
        public static function ofExternal(): array {
          return [[1]];
        }
      }
      """

  Scenario: Psalter keeps data providers that may need an instance
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      abstract class BaseTestCase extends TestCase {
        public function two(): int {
          return 2;
        }
      }

      final class MyTestCase extends BaseTestCase {
        private function one(): int {
          return 1;
        }

        public static function three(): int {
          return 3;
        }

        public function usesThis(): array {
          return [[array_sum(array_map(fn(int $int): int => $int + $this->one(), [1]))]];
        }

        public function variable(): array {
          $name = 'this';
          return [[(int) ($$name === null)]];
        }

        public function compacted(): array {
          return [[count(compact('this'))]];
        }

        public function evaluated(): array {
          return [[(int) eval('return $this->one();')]];
        }

        public function included(): array {
          return [[(int) include 'one.php']];
        }

        public function parentCall(): array {
          return [[parent::two()]];
        }

        public function staticCall(): array {
          return [[static::three()]];
        }

        public function selfCall(): array {
          return [[self::one()]];
        }

        public function control(): array {
          return [[self::three()]];
        }

        #[DataProvider('usesThis')]
        #[DataProvider('variable')]
        #[DataProvider('compacted')]
        #[DataProvider('evaluated')]
        #[DataProvider('included')]
        #[DataProvider('parentCall')]
        #[DataProvider('staticCall')]
        #[DataProvider('selfCall')]
        #[DataProvider('control')]
        public function testAll(int $int): void {
          $this->assertGreaterThan(0, $int);
        }
      }
      """
    When I run Psalter with the issues "InvalidDataProvider"
    Then the code is
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      abstract class BaseTestCase extends TestCase {
        public function two(): int {
          return 2;
        }
      }

      final class MyTestCase extends BaseTestCase {
        private function one(): int {
          return 1;
        }

        public static function three(): int {
          return 3;
        }

        public function usesThis(): array {
          return [[array_sum(array_map(fn(int $int): int => $int + $this->one(), [1]))]];
        }

        public function variable(): array {
          $name = 'this';
          return [[(int) ($$name === null)]];
        }

        public function compacted(): array {
          return [[count(compact('this'))]];
        }

        public function evaluated(): array {
          return [[(int) eval('return $this->one();')]];
        }

        public function included(): array {
          return [[(int) include 'one.php']];
        }

        public function parentCall(): array {
          return [[parent::two()]];
        }

        public function staticCall(): array {
          return [[static::three()]];
        }

        public function selfCall(): array {
          return [[self::one()]];
        }

        public static function control(): array {
          return [[self::three()]];
        }

        #[DataProvider('usesThis')]
        #[DataProvider('variable')]
        #[DataProvider('compacted')]
        #[DataProvider('evaluated')]
        #[DataProvider('included')]
        #[DataProvider('parentCall')]
        #[DataProvider('staticCall')]
        #[DataProvider('selfCall')]
        #[DataProvider('control')]
        public function testAll(int $int): void {
          $this->assertGreaterThan(0, $int);
        }
      }
      """

  Scenario: Psalter keeps data providers that other declarations or PHPUnit depend on, and suppressed ones
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      abstract class ParentTestCase extends TestCase {
        public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class OverridesTestCase extends ParentTestCase {
        #[\Override]
        public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      interface Provides {
        public function provide(): array;
      }

      final class ImplementsTestCase extends TestCase implements Provides {
        #[\Override]
        public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      trait RequiresProvider {
        abstract public function provide(): array;
      }

      final class ImplementsTraitTestCase extends TestCase {
        use RequiresProvider;

        public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      trait ProvidesInTrait {
        public function provide(): array {
          return [[1]];
        }
      }

      final class UsesTraitTestCase extends TestCase {
        use ProvidesInTrait;

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class RunByPhpUnitTestCase extends TestCase {
        private function testData(): array {
          return [[1]];
        }

        #[DataProvider('testData')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class CommentTestCase extends TestCase {
        final /* why */ public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      /**
       * @psalm-suppress InvalidDataProvider
       */
      final class SuppressedTestCase extends TestCase {
        public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class ControlTestCase extends TestCase {
        private function control(): array {
          return [[1]];
        }

        #[DataProvider('control')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalter with the issues "InvalidDataProvider"
    Then the code is
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      abstract class ParentTestCase extends TestCase {
        public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class OverridesTestCase extends ParentTestCase {
        #[\Override]
        public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      interface Provides {
        public function provide(): array;
      }

      final class ImplementsTestCase extends TestCase implements Provides {
        #[\Override]
        public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      trait RequiresProvider {
        abstract public function provide(): array;
      }

      final class ImplementsTraitTestCase extends TestCase {
        use RequiresProvider;

        public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      trait ProvidesInTrait {
        public function provide(): array {
          return [[1]];
        }
      }

      final class UsesTraitTestCase extends TestCase {
        use ProvidesInTrait;

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class RunByPhpUnitTestCase extends TestCase {
        private function testData(): array {
          return [[1]];
        }

        #[DataProvider('testData')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class CommentTestCase extends TestCase {
        final /* why */ public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      /**
       * @psalm-suppress InvalidDataProvider
       */
      final class SuppressedTestCase extends TestCase {
        public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class ControlTestCase extends TestCase {
        public static function control(): array {
          return [[1]];
        }

        #[DataProvider('control')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
