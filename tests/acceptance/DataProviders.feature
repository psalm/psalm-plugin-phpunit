Feature: Data providers

  Background:
    Given PHPUnit identifies as version "11.5.0"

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

  Scenario: Missing @dataProvider is reported on the line of the tag
    Given I have the following code
    """
      final class MyTestCase extends TestCase
      {
        /**
         * @param mixed $int
         * @return void
         * @dataProvider provide
         */
        public function testSomething($int) {
          $this->assertEquals(1, $int);
        }
      }
    """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                               | Line |
      | UndefinedMethod | Provider method NS\MyTestCase::provide is not defined | 10   |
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

  Scenario: Valid iterable data provider is allowed
    Given I have the following code
      """
      final class MyTestCase extends TestCase
      {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public static function provide() {
          yield [1];
        }

        /**
         * @dataProvider provide
         */
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see no errors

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

  Scenario: Non-static @dataProvider is reported
    Given I have the following code
      """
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
         * @dataProvider provide
         */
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

  Scenario: Non-public @dataProvider is reported
    Given I have the following code
      """
      final class MyTestCase extends TestCase
      {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        protected static function provide() {
          yield [1];
        }

        /**
         * @dataProvider provide
         */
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

  Scenario: Non-static external data provider is reported
    Given I have the following code
      """
      /** @psalm-pure */
      final class External {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public function provide() {
          yield [1];
        }
      }

      final class MyTestCase extends TestCase {
        /**
         * @dataProvider External::provide
         */
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                   |
      | InvalidDataProvider | Data provider method NS\External::provide must be static |
    And I see no other errors

  Scenario: Non-public external data provider is reported
    Given I have the following code
      """
      /** @psalm-pure */
      final class External {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        protected static function provide() {
          yield [1];
        }
      }

      final class MyTestCase extends TestCase {
        /**
         * @dataProvider External::provide
         */
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                | Message                                                   |
      | InvalidDataProvider | Data provider method NS\External::provide must be public |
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

  Scenario: Non-static implementation of an abstract @dataProvider is reported
    Given I have the following code
      """
      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        abstract public function provide();

        /**
         * @dataProvider provide
         */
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

  Scenario: Static implementation of an abstract @dataProvider is not reported
    Given I have the following code
      """
      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        abstract public static function provide();

        /**
         * @dataProvider provide
         */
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

  Scenario: Docblock data provider is ignored when the test has a #[DataProvider] attribute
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

        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public function legacy() {
          yield [1];
        }

        /**
         * @dataProvider legacy
         */
        #[Attributes\DataProvider('provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Docblock data provider is ignored when the test has another PHPUnit attribute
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

      final class MyTestCase extends TestCase
      {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        public function legacy() {
          yield [1];
        }

        /**
         * @dataProvider legacy
         */
        #[Attributes\DataProviderExternal(External::class, 'provide')]
        public function testSomething(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Multiple valid iterable @dataProvider are allowed, and all are used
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

        /**
         * @dataProvider provider1
         * @dataProvider provider2
         */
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

  Scenario: Docblock data provider next to a PHPUnit attribute that is not a provider is not resolved
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\Group;

      final class MyTestCase extends TestCase {
        /**
         * @dataProvider provideCents
         */
        #[Group('money')]
        public function testCents(int $cents = 100): void {
          $this->assertSame(100, $cents);
        }
      }
      """
    When I run Psalm
    Then I see no errors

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

  Scenario: Invalid implementation of an abstract data provider of an inherited @test method is reported
    Given I have the following code
      """
      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int,array<int,int>>
         * @psalm-pure
         */
        abstract public function provide();

        /**
         * @test
         * @dataProvider provide
         */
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

      enum Suit {
        case Hearts;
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
        #[\Deprecated('a static function')]
        // Why
        private function privateInstance(): iterable {
          yield [1];
        }

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        final /* a */ protected /* b */ function  finalProvider (): iterable {
          yield [1];
        }

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        function noVisibility(): iterable {
          yield [1];
        }

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        static private function reversed(): iterable {
          yield array_map(static fn(int $int): int => $int + self::one(), [0]);
        }

        /**
         * @return list<array{int}>
         * @psalm-pure
         */
        public function lookalikes(): array {
          $columns = [['title', 'total'], ['asc', 'amount'], [Suit::class, 'cases']];
          $row = [__CLASS__, 'row'];
          return [[count(Suit::cases())], [count($columns)], $row(1)];
        }

        /**
         * @return array{int}
         * @psalm-pure
         */
        public static function row(int $int): array {
          return [$int];
        }

        /** @psalm-pure */
        public function total(): int {
          return 1;
        }

        /** @psalm-pure */
        public function amount(): int {
          return 1;
        }

        /** @psalm-pure */
        private static function one(): int {
          return 1;
        }

        #[DataProvider('instance')]
        #[DataProvider('privateInstance')]
        #[DataProvider('finalProvider')]
        #[DataProvider('noVisibility')]
        #[DataProvider('reversed')]
        #[DataProvider('lookalikes')]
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
    And I run Psalter with the issues "InvalidDataProvider"
    Then the code is
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      enum Suit {
        case Hearts;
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
        #[\Deprecated('a static function')]
        // Why
        public static function privateInstance(): iterable {
          yield [1];
        }

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        final /* a */ public static /* b */ function  finalProvider (): iterable {
          yield [1];
        }

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        static function noVisibility(): iterable {
          yield [1];
        }

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        static public function reversed(): iterable {
          yield array_map(static fn(int $int): int => $int + self::one(), [0]);
        }

        /**
         * @return list<array{int}>
         * @psalm-pure
         */
        public static function lookalikes(): array {
          $columns = [['title', 'total'], ['asc', 'amount'], [Suit::class, 'cases']];
          $row = [__CLASS__, 'row'];
          return [[count(Suit::cases())], [count($columns)], $row(1)];
        }

        /**
         * @return array{int}
         * @psalm-pure
         */
        public static function row(int $int): array {
          return [$int];
        }

        /** @psalm-pure */
        public function total(): int {
          return 1;
        }

        /** @psalm-pure */
        public function amount(): int {
          return 1;
        }

        /** @psalm-pure */
        private static function one(): int {
          return 1;
        }

        #[DataProvider('instance')]
        #[DataProvider('privateInstance')]
        #[DataProvider('finalProvider')]
        #[DataProvider('noVisibility')]
        #[DataProvider('reversed')]
        #[DataProvider('lookalikes')]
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

  Scenario: Psalter fixes the data providers of traits, parents and other classes in their own file
    Given I have the following code in "shared.php"
      """
      <?php
      namespace NS;

      trait Provides {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        private function ofTrait(): iterable {
          yield [1];
        }
      }

      abstract class BaseTestCase extends \PHPUnit\Framework\TestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        protected function ofParent(): iterable {
          yield [1];
        }
      }

      final class External {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public function ofExternal(): iterable {
          yield [1];
        }
      }
      """
    And I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\Attributes\DataProviderExternal;

      final class FirstTestCase extends BaseTestCase {
        use Provides;

        #[DataProvider('ofTrait')]
        #[DataProvider('ofParent')]
        #[DataProviderExternal(External::class, 'ofExternal')]
        public function testFirst(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class SecondTestCase extends BaseTestCase {
        use Provides;

        #[DataProvider('ofTrait')]
        #[DataProvider('ofParent')]
        #[DataProviderExternal(External::class, 'ofExternal')]
        public function testSecond(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalter with the issues "InvalidDataProvider"
    And I run Psalter with the issues "InvalidDataProvider"
    Then the code in "shared.php" is
      """
      <?php
      namespace NS;

      trait Provides {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public static function ofTrait(): iterable {
          yield [1];
        }
      }

      abstract class BaseTestCase extends \PHPUnit\Framework\TestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public static function ofParent(): iterable {
          yield [1];
        }
      }

      final class External {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public static function ofExternal(): iterable {
          yield [1];
        }
      }
      """
    And the code is
      """
      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\Attributes\DataProviderExternal;

      final class FirstTestCase extends BaseTestCase {
        use Provides;

        #[DataProvider('ofTrait')]
        #[DataProvider('ofParent')]
        #[DataProviderExternal(External::class, 'ofExternal')]
        public function testFirst(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class SecondTestCase extends BaseTestCase {
        use Provides;

        #[DataProvider('ofTrait')]
        #[DataProvider('ofParent')]
        #[DataProviderExternal(External::class, 'ofExternal')]
        public function testSecond(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Psalter keeps the data providers of files and class hierarchies that are not analysed
    Given I have the following code in "shared.php"
      """
      <?php
      namespace NS;

      trait Provides {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        private function ofTrait(): iterable {
          yield [1];
        }
      }

      abstract class BaseTestCase extends \PHPUnit\Framework\TestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        protected function ofParent(): iterable {
          yield [1];
        }
      }

      final class External {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public function ofExternal(): iterable {
          yield [1];
        }
      }
      """
    And I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\Attributes\DataProviderExternal;

      class OpenTestCase extends TestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public function provide(): iterable {
          yield [1];
        }

        #[DataProvider('provide')]
        #[DataProviderExternal(External::class, 'ofExternal')]
        public function testOpen(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class FinalTestCase extends TestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public function provideFinal(): iterable {
          yield [1];
        }

        #[DataProvider('provideFinal')]
        public function testFinal(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    And I have the following code in "autoload.php"
      """
      <?php
      spl_autoload_register(static function (string $class): void {
        if ($class === 'NS\External') {
          require __DIR__ . '/shared.php';
        }
      });
      """
    And the config uses the autoloader "autoload.php"
    Then Psalm can fix 1 of the issues on "code.php"
    When I run Psalter with the issues "InvalidDataProvider" on "code.php"
    Then the code in "shared.php" is
      """
      <?php
      namespace NS;

      trait Provides {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        private function ofTrait(): iterable {
          yield [1];
        }
      }

      abstract class BaseTestCase extends \PHPUnit\Framework\TestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        protected function ofParent(): iterable {
          yield [1];
        }
      }

      final class External {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public function ofExternal(): iterable {
          yield [1];
        }
      }
      """
    And the code is
      """
      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\Attributes\DataProviderExternal;

      class OpenTestCase extends TestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public function provide(): iterable {
          yield [1];
        }

        #[DataProvider('provide')]
        #[DataProviderExternal(External::class, 'ofExternal')]
        public function testOpen(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class FinalTestCase extends TestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public static function provideFinal(): iterable {
          yield [1];
        }

        #[DataProvider('provideFinal')]
        public function testFinal(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """

  Scenario: Psalter keeps data providers that need an instance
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

        public function closure(): array {
          return [array_map(fn(int $int): int => $int + $this->one(), [1])];
        }

        public function variable(): array {
          $name = 'this';
          return [[(int) ($$name === null)]];
        }

        public function compacted(): array {
          return [[count(compact('this'))]];
        }

        public function parentCall(): array {
          return [[parent::two()]];
        }

        public function selfCall(): array {
          return [[self::one()]];
        }

        public function firstClass(): array {
          $one = self::one(...);
          return [[$one()]];
        }

        public function arrayCallable(): array {
          return [[(int) call_user_func([self::class, 'one'])]];
        }

        public function stringCallable(): array {
          return [[(int) call_user_func('parent::two')]];
        }

        public function classConstantCallable(): array {
          return [array_map([__CLASS__, 'one'], [1])];
        }

        public function variableCallable(): array {
          $method = 'one';
          return [array_map([self::class, $method], [1])];
        }

        public function namedCallable(): array {
          return [array_map(['NS\MyTestCase', 'one'], [1])];
        }

        public function namedStringCallable(): array {
          return [array_map('NS\MyTestCase::one', [1])];
        }

        public function concatenatedCallable(): array {
          return [array_map(__CLASS__ . '::one', [1])];
        }

        public function evaluated(): array {
          return [[(int) eval('return $this->one();')]];
        }

        public function included(): array {
          return [[(int) include 'one.php']];
        }

        public function control(): array {
          return [[self::three()]];
        }

        private static function three(): int {
          return 3;
        }

        #[DataProvider('closure')]
        #[DataProvider('variable')]
        #[DataProvider('compacted')]
        #[DataProvider('parentCall')]
        #[DataProvider('selfCall')]
        #[DataProvider('firstClass')]
        #[DataProvider('arrayCallable')]
        #[DataProvider('stringCallable')]
        #[DataProvider('classConstantCallable')]
        #[DataProvider('variableCallable')]
        #[DataProvider('namedCallable')]
        #[DataProvider('namedStringCallable')]
        #[DataProvider('concatenatedCallable')]
        #[DataProvider('evaluated')]
        #[DataProvider('included')]
        #[DataProvider('control')]
        public function testAll(int $int): void {
          $this->assertGreaterThan(0, $int);
        }
      }

      trait ProvidesSelf {
        public function ofTrait(): array {
          return [[self::four()]];
        }

        public function ofTraitSelfCallable(): array {
          return [array_map([self::class, 'five'], [1])];
        }

        public function ofTraitCallable(): array {
          return [array_map([__CLASS__, 'five'], [1])];
        }

        public static function four(): int {
          return 4;
        }
      }

      final class OverridesTraitTestCase extends TestCase {
        use ProvidesSelf;

        public function four(): int {
          return 4;
        }

        public function five(int $int): int {
          return 4 + $int;
        }

        #[DataProvider('ofTrait')]
        #[DataProvider('ofTraitSelfCallable')]
        #[DataProvider('ofTraitCallable')]
        public function testTrait(int $int): void {
          $this->assertGreaterThan(3, $int);
        }
      }

      class OpenTestCase extends TestCase {
        public function lateStaticBinding(): array {
          return [[static::four()]];
        }

        public static function four(): int {
          return 4;
        }

        #[DataProvider('lateStaticBinding')]
        public function testOpen(int $int): void {
          $this->assertSame(4, $int);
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

        public function closure(): array {
          return [array_map(fn(int $int): int => $int + $this->one(), [1])];
        }

        public function variable(): array {
          $name = 'this';
          return [[(int) ($$name === null)]];
        }

        public function compacted(): array {
          return [[count(compact('this'))]];
        }

        public function parentCall(): array {
          return [[parent::two()]];
        }

        public function selfCall(): array {
          return [[self::one()]];
        }

        public function firstClass(): array {
          $one = self::one(...);
          return [[$one()]];
        }

        public function arrayCallable(): array {
          return [[(int) call_user_func([self::class, 'one'])]];
        }

        public function stringCallable(): array {
          return [[(int) call_user_func('parent::two')]];
        }

        public function classConstantCallable(): array {
          return [array_map([__CLASS__, 'one'], [1])];
        }

        public function variableCallable(): array {
          $method = 'one';
          return [array_map([self::class, $method], [1])];
        }

        public function namedCallable(): array {
          return [array_map(['NS\MyTestCase', 'one'], [1])];
        }

        public function namedStringCallable(): array {
          return [array_map('NS\MyTestCase::one', [1])];
        }

        public function concatenatedCallable(): array {
          return [array_map(__CLASS__ . '::one', [1])];
        }

        public function evaluated(): array {
          return [[(int) eval('return $this->one();')]];
        }

        public function included(): array {
          return [[(int) include 'one.php']];
        }

        public static function control(): array {
          return [[self::three()]];
        }

        private static function three(): int {
          return 3;
        }

        #[DataProvider('closure')]
        #[DataProvider('variable')]
        #[DataProvider('compacted')]
        #[DataProvider('parentCall')]
        #[DataProvider('selfCall')]
        #[DataProvider('firstClass')]
        #[DataProvider('arrayCallable')]
        #[DataProvider('stringCallable')]
        #[DataProvider('classConstantCallable')]
        #[DataProvider('variableCallable')]
        #[DataProvider('namedCallable')]
        #[DataProvider('namedStringCallable')]
        #[DataProvider('concatenatedCallable')]
        #[DataProvider('evaluated')]
        #[DataProvider('included')]
        #[DataProvider('control')]
        public function testAll(int $int): void {
          $this->assertGreaterThan(0, $int);
        }
      }

      trait ProvidesSelf {
        public function ofTrait(): array {
          return [[self::four()]];
        }

        public function ofTraitSelfCallable(): array {
          return [array_map([self::class, 'five'], [1])];
        }

        public function ofTraitCallable(): array {
          return [array_map([__CLASS__, 'five'], [1])];
        }

        public static function four(): int {
          return 4;
        }
      }

      final class OverridesTraitTestCase extends TestCase {
        use ProvidesSelf;

        public function four(): int {
          return 4;
        }

        public function five(int $int): int {
          return 4 + $int;
        }

        #[DataProvider('ofTrait')]
        #[DataProvider('ofTraitSelfCallable')]
        #[DataProvider('ofTraitCallable')]
        public function testTrait(int $int): void {
          $this->assertGreaterThan(3, $int);
        }
      }

      class OpenTestCase extends TestCase {
        public function lateStaticBinding(): array {
          return [[static::four()]];
        }

        public static function four(): int {
          return 4;
        }

        #[DataProvider('lateStaticBinding')]
        public function testOpen(int $int): void {
          $this->assertSame(4, $int);
        }
      }
      """

  Scenario: Psalter keeps data providers whose modifiers matter to other declarations or PHPUnit
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\Before;
      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\Attributes\DataProviderExternal;

      abstract class ParentTestCase extends TestCase {
        public function provide(): array {
          return [[1]];
        }
      }

      final class OverridesParentTestCase extends ParentTestCase {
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

      final class ImplementsInterfaceTestCase extends TestCase implements Provides {
        #[\Override]
        public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      abstract class InheritedTestCase extends TestCase {
        public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class InheritsForInterfaceTestCase extends InheritedTestCase implements Provides {}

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

      class PrivateTestCase extends TestCase {
        private function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class RedeclaresPrivateTestCase extends PrivateTestCase {
        private function provide(): array {
          return [[1]];
        }
      }

      trait SharedProvider {
        public function shared(): array {
          return [[1]];
        }
      }

      final class AliasTestCase extends TestCase {
        use SharedProvider {
          shared as provide;
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      trait HiddenProvider {
        public function hidden(): array {
          return [[1]];
        }
      }

      final class AdaptsVisibilityTestCase extends TestCase {
        use HiddenProvider {
          hidden as protected;
        }

        #[DataProvider('hidden')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class Invokable {
        public function __invoke(): array {
          return [[1]];
        }
      }

      final class InvokesTestCase extends TestCase {
        #[DataProviderExternal(Invokable::class, '__invoke')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class MagicTestCase extends TestCase {
        public function __call(string $name, array $arguments): array {
          return [];
        }

        private function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class RunByPhpUnitTestCase extends TestCase {
        private function testData(): array {
          return [[1]];
        }

        #[Before]
        private function before(): array {
          return [[1]];
        }

        #[DataProvider('testData')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }

        #[DataProvider('before')]
        public function testBefore(int $int): void {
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
      use PHPUnit\Framework\Attributes\Before;
      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\Attributes\DataProviderExternal;

      abstract class ParentTestCase extends TestCase {
        public function provide(): array {
          return [[1]];
        }
      }

      final class OverridesParentTestCase extends ParentTestCase {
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

      final class ImplementsInterfaceTestCase extends TestCase implements Provides {
        #[\Override]
        public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      abstract class InheritedTestCase extends TestCase {
        public function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class InheritsForInterfaceTestCase extends InheritedTestCase implements Provides {}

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

      class PrivateTestCase extends TestCase {
        private function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class RedeclaresPrivateTestCase extends PrivateTestCase {
        public static function provide(): array {
          return [[1]];
        }
      }

      trait SharedProvider {
        public function shared(): array {
          return [[1]];
        }
      }

      final class AliasTestCase extends TestCase {
        use SharedProvider {
          shared as provide;
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      trait HiddenProvider {
        public function hidden(): array {
          return [[1]];
        }
      }

      final class AdaptsVisibilityTestCase extends TestCase {
        use HiddenProvider {
          hidden as protected;
        }

        #[DataProvider('hidden')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class Invokable {
        public function __invoke(): array {
          return [[1]];
        }
      }

      final class InvokesTestCase extends TestCase {
        #[DataProviderExternal(Invokable::class, '__invoke')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class MagicTestCase extends TestCase {
        public function __call(string $name, array $arguments): array {
          return [];
        }

        private function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      final class RunByPhpUnitTestCase extends TestCase {
        private function testData(): array {
          return [[1]];
        }

        #[Before]
        private function before(): array {
          return [[1]];
        }

        #[DataProvider('testData')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }

        #[DataProvider('before')]
        public function testBefore(int $int): void {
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

  Scenario: Psalter keeps data providers when the issue is suppressed
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      final class MethodTestCase extends TestCase {
        private function provide(): array {
          return [[1]];
        }

        /**
         * @psalm-suppress InvalidDataProvider
         */
        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      /**
       * @psalm-suppress InvalidDataProvider
       */
      final class ClassTestCase extends TestCase {
        private function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalter with the issues "InvalidDataProvider"
    Then the code is
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      final class MethodTestCase extends TestCase {
        private function provide(): array {
          return [[1]];
        }

        /**
         * @psalm-suppress InvalidDataProvider
         */
        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }

      /**
       * @psalm-suppress InvalidDataProvider
       */
      final class ClassTestCase extends TestCase {
        private function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """

  Scenario: Psalter keeps data providers when the issue is suppressed in the config
    Given the config suppresses the plugin issue "InvalidDataProvider"
    And I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      final class MyTestCase extends TestCase {
        private function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalter with the issues "InvalidDataProvider"
    Then the code is
      """
      use PHPUnit\Framework\Attributes\DataProvider;

      final class MyTestCase extends TestCase {
        private function provide(): array {
          return [[1]];
        }

        #[DataProvider('provide')]
        public function testIt(int $int): void {
          $this->assertSame(1, $int);
        }
      }
      """
