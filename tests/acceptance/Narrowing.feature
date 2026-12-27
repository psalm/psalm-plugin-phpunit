Feature: Test parameter narrowing

  Background:
    Given PHPUnit identifies as version "12.0.0"

  Scenario: Test parameters are narrowed to the types of their data provider
    Given I have the following code
      """
      final class SomeTest extends TestCase {
        /**
         * @return array<string, array{data: array<string, string>}>
         * @psalm-pure
         */
        public static function getData(): array {
          return ['some data' => ['data' => ['foo' => 'bar', 'bar' => 'foo']]];
        }

        #[\PHPUnit\Framework\Attributes\DataProvider('getData')]
        public function testSomething(array $data): void {
          /** @psalm-check-type-exact $data = array<string, string> */
          foreach ($data as $key => $value) {
            $this->assertNotEmpty($key . $value);
          }
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Test parameters are narrowed to the types of a #[DataProvider] list shape
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase {
        /**
         * @return iterable<string, array{int, non-empty-string}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield 'dataset' => [1, 'a'];
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(mixed $count, mixed $name): void {
          /**
           * @psalm-check-type-exact $count = int
           * @psalm-check-type-exact $name = non-empty-string
           */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Test parameters are narrowed to the types of an external provider
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      /** @psalm-pure */
      final class External {
        /**
         * @return iterable<string, array{string}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield 'dataset' => ['a'];
        }
      }

      final class MyTestCase extends TestCase {
        #[Attributes\DataProviderExternal(External::class, 'provide')]
        public function testAttribute(mixed $name): void {
          /** @psalm-check-type-exact $name = string */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Test parameters are narrowed to the union of the types of several providers
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public static function ints(): iterable {
          yield [1];
        }

        /**
         * @return iterable<int, array{string}>
         * @psalm-pure
         */
        public static function strings(): iterable {
          yield ['a'];
        }

        #[Attributes\DataProvider('ints')]
        #[Attributes\DataProvider('strings')]
        public function testSomething(mixed $value): void {
          /** @psalm-check-type-exact $value = int|string */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Test parameters are narrowed by the names of a string-keyed dataset
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase {
        /**
         * @return iterable<string, array{label: string, cents: int}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield 'dataset' => ['label' => 'a', 'cents' => 100];
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(mixed $cents, mixed $label): void {
          /**
           * @psalm-check-type-exact $cents = int
           * @psalm-check-type-exact $label = string
           */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Parameters that receive the return value of a depended-upon test are not narrowed
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase {
        public function testOne(): string {
          $this->assertTrue(true);
          return 'bar';
        }

        /**
         * @return iterable<int, array<int, int>>
         * @psalm-pure
         */
        public static function array(): iterable {
          yield [1];
        }

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public static function shape(): iterable {
          yield [1];
        }

        #[Attributes\DataProvider('array')]
        #[Attributes\Depends('testOne')]
        public function testFromArray(mixed $value, mixed $dependency): void {
          /**
           * @psalm-check-type-exact $value = mixed
           * @psalm-check-type-exact $dependency = mixed
           */
          $this->assertTrue(true);
        }

        #[Attributes\DataProvider('shape')]
        #[Attributes\Depends('testOne')]
        public function testFromShape(mixed $value, mixed $dependency): void {
          /**
           * @psalm-check-type-exact $value = int
           * @psalm-check-type-exact $dependency = mixed
           */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Parameters that a dataset may not provide are not narrowed
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase {
        /**
         * @return iterable<int, array{label: string, cents?: int}>
         * @psalm-pure
         */
        public static function optionalKey(): iterable {
          yield ['label' => 'a'];
        }

        /**
         * @return iterable<int, array{int, string}>
         * @psalm-pure
         */
        public static function full(): iterable {
          yield [1, 'a'];
        }

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public static function short(): iterable {
          yield [1];
        }

        #[Attributes\DataProvider('optionalKey')]
        public function testOptionalKey(mixed $label, mixed $cents = null): void {
          /**
           * @psalm-check-type-exact $label = string
           * @psalm-check-type-exact $cents = mixed
           */
          $this->assertTrue(true);
        }

        #[Attributes\DataProvider('full')]
        #[Attributes\DataProvider('short')]
        public function testOmittedByOneProvider(mixed $number, mixed $name = null): void {
          /**
           * @psalm-check-type-exact $number = int
           * @psalm-check-type-exact $name = mixed
           */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Variadic parameters are not narrowed
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase {
        /**
         * @return iterable<int, array{int, string, string}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield [1, 'a', 'b'];
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(mixed $number, mixed ...$names): void {
          /**
           * @psalm-check-type-exact $number = int
           * @psalm-check-type-exact $names = array<array-key, mixed>
           */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Ints provided to a float parameter are not narrowed to int
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase {
        /**
         * @return iterable<int, array{int, int}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield [1, 2];
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(float $float, int|float $either): void {
          /**
           * @psalm-check-type-exact $float = float
           * @psalm-check-type-exact $either = int
           */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Test parameters are narrowed per class that uses a test trait
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      trait MyTestTrait {
        /**
         * @return iterable<int, array{int|string}>
         * @psalm-pure
         */
        abstract public static function provide(): iterable;

        #[Attributes\DataProvider('provide')]
        public function testSomething(mixed $value): void {
          /** @psalm-trace $value */
          $this->assertTrue(true);
        }
      }

      final class IntTestCase extends TestCase {
        use MyTestTrait;

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        #[\Override]
        public static function provide(): iterable {
          yield [1];
        }
      }

      final class StringTestCase extends TestCase {
        use MyTestTrait;

        /**
         * @return iterable<int, array{string}>
         * @psalm-pure
         */
        #[\Override]
        public static function provide(): iterable {
          yield ['a'];
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type  | Message    |
      | Trace | $value: int    |
      | Trace | $value: string |
    And I see no other errors

  Scenario: Test parameters are narrowed to the provider type of the class that declares the test
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      abstract class BaseTestCase extends TestCase {
        /**
         * @return iterable<int, array{int|string}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield [1];
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(mixed $value): void {
          /** @psalm-trace $value */
          $this->assertTrue(true);
        }
      }

      final class ChildTestCase extends BaseTestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        #[\Override]
        public static function provide(): iterable {
          yield [1];
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type  | Message           |
      | Trace | $value: int\|string |
    And I see no other errors

  Scenario: Calling a test method directly is not checked against the provider types
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase {
        /**
         * @return iterable<string, array{data: array<string, string>}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield 'dataset' => ['data' => ['a' => 'b']];
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(array $data): void {
          /** @psalm-check-type-exact $data = array<string, string> */
          $this->assertTrue(true);
        }

        public function testCaller(): void {
          $this->testSomething(['a' => 1]);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Narrowed test parameters are still reported as unused
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase {
        /**
         * @return iterable<int, array{int, int}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield [1, 2];
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(mixed $number, mixed $unused): void {
          /** @psalm-check-type-exact $unused = int */
          $this->assertSame(1, $number);
        }
      }
      """
    When I run Psalm with dead code detection
    Then I see these errors
      | Type        | Message                                     |
      | UnusedParam | Param #2 is never referenced in this method |
    And I see no other errors

  Scenario: Test parameters are not narrowed when a provider cannot be read
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase {
        private const STRINGS = 'strings';

        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public static function ints(): iterable {
          yield [1];
        }

        /**
         * @return iterable<int, array{string}>
         * @psalm-pure
         */
        public static function strings(): iterable {
          yield ['a'];
        }

        #[Attributes\DataProvider('ints')]
        #[Attributes\DataProvider(self::STRINGS)]
        public function testConstantProvider(mixed $value): void {
          /** @psalm-check-type-exact $value = mixed */
          $this->assertTrue(true);
        }

        #[Attributes\DataProvider('ints')]
        #[Attributes\DataProviderExternal(MyTestCase::class, self::STRINGS)]
        public function testExternalProvider(mixed $value): void {
          /** @psalm-check-type-exact $value = mixed */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Test parameters are not narrowed when a provider does not prove them
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public static function positional(): iterable {
          yield [1];
        }

        /**
         * @return iterable<int, array{5: string}>
         * @psalm-pure
         */
        public static function renumbered(): iterable {
          yield [5 => 'a'];
        }

        #[Attributes\DataProvider('positional')]
        #[Attributes\DataProvider('renumbered')]
        public function testSomething(mixed $value): void {
          /** @psalm-check-type-exact $value = mixed */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Test parameters are not narrowed to values that depended-upon tests may replace
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase {
        public function testOne(): string {
          $this->assertTrue(true);
          return 'bar';
        }

        /**
         * @return iterable<int, array<int, int>>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield [];
        }

        #[Attributes\DataProvider('provide')]
        #[Attributes\Depends('testOne')]
        public function testSomething(mixed $value, mixed $dependency): void {
          /**
           * @psalm-check-type-exact $value = mixed
           * @psalm-check-type-exact $dependency = mixed
           */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Test parameters are not narrowed outside of test cases
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class NotATestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield [1];
        }

        #[Attributes\DataProvider('provide')]
        public function testSomething(mixed $value): void {
          /** @psalm-check-type-exact $value = mixed */
          echo 1;
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Test parameters are not narrowed in methods that PHPUnit does not run
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield [1];
        }

        #[Attributes\DataProvider('provide')]
        public function helper(mixed $value): void {
          /** @psalm-check-type-exact $value = mixed */
          $this->assertTrue(true);
        }

        #[Attributes\DataProvider('provide')]
        protected function testProtected(mixed $value): void {
          /** @psalm-check-type-exact $value = mixed */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Test parameters are narrowed by the name a trait method is imported with
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      trait MyTestTrait {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield [1];
        }

        #[Attributes\DataProvider('provide')]
        public function something(mixed $value): void {
          /** @psalm-trace $value */
          $this->assertTrue(true);
        }
      }

      final class AliasedTestCase extends TestCase {
        use MyTestTrait { something as testSomething; }
      }

      final class PlainTestCase extends TestCase {
        use MyTestTrait;
      }

      trait AliasingTrait {
        use MyTestTrait { something as testSomething; }
      }

      final class NestedAliasTestCase extends TestCase {
        use AliasingTrait;
      }
      """
    When I run Psalm
    Then I see these errors
      | Type  | Message         |
      | Trace | $value: int     |
      | Trace | $value: int     |
      | Trace | $value: mixed   |
    And I see no other errors

  Scenario: Test parameters follow the visibility a trait method is imported with
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      trait MyTestTrait {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield [1];
        }

        #[Attributes\DataProvider('provide')]
        protected function something(mixed $value): void {
          /** @psalm-trace $value */
          $this->assertTrue(true);
        }

        #[Attributes\DataProvider('provide')]
        public function testHidden(mixed $other): void {
          /** @psalm-trace $other */
          $this->assertTrue(true);
        }
      }

      final class MyTestCase extends TestCase {
        use MyTestTrait {
          something as public testSomething;
          testHidden as private;
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type  | Message        |
      | Trace | $value: int    |
      | Trace | $other: mixed  |
    And I see no other errors

  Scenario: Test parameters are not narrowed in methods whose name only resembles test in another case
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes;

      final class MyTestCase extends TestCase {
        /**
         * @return iterable<int, array{int}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield [1];
        }

        #[Attributes\DataProvider('provide')]
        public function TestHelper(mixed $value): void {
          /** @psalm-check-type-exact $value = mixed */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Test parameters are narrowed to the class that uses a trait provider
    Given I have the following code
      """
      /** @psalm-immutable */
      trait ProviderTrait {
        /**
         * @return iterable<int, array{self}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield [new self()];
        }
      }

      /** @psalm-immutable */
      final class Payload {
        use ProviderTrait;
      }

      final class MyTestCase extends TestCase {
        #[\PHPUnit\Framework\Attributes\DataProviderExternal(Payload::class, 'provide')]
        public function testSomething(mixed $payload): void {
          /** @psalm-check-type-exact $payload = Payload */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Test parameters are narrowed to the types of their #[TestWith] dataset
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\TestWith;

      enum Suit: string { case Hearts = 'h'; }

      final class MyTestCase extends TestCase {
        private const CENTS = 100;

        #[TestWith([['cents' => 100]])]
        public function testPrice(array $row): void {
          /** @psalm-check-type-exact $row = array{cents: int} */
          echo number_format($row['cents']);
        }

        #[TestWith([1, 1.5, 'a', true, Suit::Hearts, self::CENTS, self::class, ['a' => ['b' => false]], [[1, 'a'], [2, 'b']], [['cents' => 100], ['label' => 'EUR']]])]
        public function testExact(mixed $int, mixed $float, mixed $string, mixed $bool, mixed $suit, mixed $cents, mixed $class, array $nested, array $pairs, array $shapes): void {
          /**
           * @psalm-check-type-exact $int = int
           * @psalm-check-type-exact $float = float
           * @psalm-check-type-exact $string = string
           * @psalm-check-type-exact $bool = bool
           * @psalm-check-type-exact $suit = Suit
           * @psalm-check-type-exact $cents = int
           * @psalm-check-type-exact $class = class-string
           * @psalm-check-type-exact $nested = array{a: array{b: bool}}
           * @psalm-check-type-exact $pairs = list<list{int, string}>
           * @psalm-check-type-exact $shapes = list{array{cents: int}, array{label: string}}
           */
          $this->assertTrue(true);
        }

        #[TestWith([[5 => 'a', 7 => 'b'], 5, 'a'])]
        public function testLookup(array $names, int $id, string $expected): void {
          /** @psalm-check-type-exact $names = array<int, string> */
          $this->assertSame($expected, $names[$id]);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Test parameters are narrowed to the union of several #[TestWith] and #[TestWithJson] datasets
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\TestWith;
      use PHPUnit\Framework\Attributes\TestWithJson;

      final class MyTestCase extends TestCase {
        #[TestWith([1])]
        #[TestWith(['a'])]
        #[TestWithJson('[true]')]
        public function testValue(mixed $value): void {
          /** @psalm-check-type-exact $value = bool|int|string */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Named #[TestWith] datasets narrow the parameters of the same names
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\TestWith;
      use PHPUnit\Framework\Attributes\TestWithJson;

      final class MyTestCase extends TestCase {
        #[TestWith(['name' => 'a', 'cents' => 1], 'first')]
        #[TestWithJson('{"cents": 2, "name": "b"}')]
        public function testPrice(mixed $cents, mixed $name): void {
          /**
           * @psalm-check-type-exact $cents = int
           * @psalm-check-type-exact $name = string
           */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Conditions and assertions on #[TestWith] parameters are not redundant
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\TestWith;

      final class MyTestCase extends TestCase {
        /** @param array{name?: string} $options */
        #[TestWith(['b', true, 1, [], [1, 2], self::class, self::class, 100, ['name' => 'a'], null])]
        #[TestWith(['a', true, 2, [], [3], self::class, self::class, 100, ['name' => 'b'], null])]
        public function testSomething(?string $nullable, bool $flag, int|string $id, array $empty, array $list, string $same, string $class, int $cents, array $options, mixed $nothing): void {
          /**
           * @psalm-check-type-exact $nullable = null|string
           * @psalm-check-type-exact $flag = bool
           * @psalm-check-type-exact $id = int|string
           * @psalm-check-type-exact $empty = array<array-key, mixed>
           * @psalm-check-type-exact $list = list<int>
           * @psalm-check-type-exact $same = class-string
           * @psalm-check-type-exact $class = class-string
           * @psalm-check-type-exact $cents = int
           * @psalm-check-type-exact $options = array{name?: string}
           * @psalm-check-type-exact $nothing = mixed
           */
          $this->assertTrue(true);
          if ($nullable === null || !$flag || is_string($id) || $empty === [] || $list === []) {
            return;
          }
          if ($same === self::class || class_exists($class)) {
            echo $list[2] ?? null;
          }
          $this->assertSame(100, $cents);
          echo $options['name'] ?? 'default';
        }

        #[TestWith([['a' => 1, 'b' => null], ['a', 1, null]])]
        #[TestWith([['a' => 1], []])]
        public function testOptional(array $row, array $items): void {
          /**
           * @psalm-check-type-exact $row = array{a: int, b?: mixed}
           * @psalm-check-type-exact $items = list{0?: string, 1?: int, 2?: mixed}
           */
          $this->assertTrue(true);
          if (array_key_exists('b', $row)) {
            return;
          }
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: #[TestWith] does not narrow next to a data provider
    Given PHPUnit identifies as version "13.1.0"
    And PHPUnit declares the DataProviderClosure attribute
    And I have the following code
      """
      use PHPUnit\Framework\Attributes\DataProvider;
      use PHPUnit\Framework\Attributes\DataProviderClosure;
      use PHPUnit\Framework\Attributes\TestWith;

      final class MyTestCase extends TestCase {
        private const PROVIDER = 'provide';

        /**
         * @return iterable<int, array{mixed}>
         * @psalm-pure
         */
        public static function provide(): iterable {
          yield ['a'];
        }

        #[DataProvider('provide')]
        #[TestWith([1])]
        public function testReadable(mixed $value): void {
          /** @psalm-check-type-exact $value = mixed */
          $this->assertTrue(true);
        }

        #[DataProvider(self::PROVIDER)]
        #[TestWith([1])]
        public function testUnreadable(mixed $value): void {
          /** @psalm-check-type-exact $value = mixed */
          $this->assertTrue(true);
        }

        #[DataProviderClosure(static function (): iterable { yield ['a']; })]
        #[TestWith([1])]
        public function testClosure(mixed $value): void {
          /** @psalm-check-type-exact $value = mixed */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                       |
      | IgnoredTestWith | PHPUnit ignores #[TestWith] next to a data provider attribute |
      | IgnoredTestWith | PHPUnit ignores #[TestWith] next to a data provider attribute |
      | IgnoredTestWith | PHPUnit ignores #[TestWith] next to a data provider attribute |
    And I see no other errors

  Scenario: #[TestWith] does not narrow what the datasets do not prove
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\Depends;
      use PHPUnit\Framework\Attributes\TestWith;
      use PHPUnit\Framework\Attributes\TestWithJson;

      final class MyTestCase extends TestCase {
        public function testOne(): int {
          return 1;
        }

        #[TestWith([1])]
        #[TestWithJson('{')]
        public function testUnreadable(mixed $value): void {
          /** @psalm-check-type-exact $value = mixed */
          $this->assertTrue(true);
        }

        #[TestWith([1, 2])]
        #[TestWith([1])]
        public function testMissing(mixed $first, mixed $second): void {
          /** @psalm-check-type-exact $second = mixed */
          $this->assertTrue(true);
        }

        #[Depends('testOne')]
        #[TestWith(['a'])]
        public function testDependency(mixed $value, mixed $dependency): void {
          /** @psalm-check-type-exact $dependency = mixed */
          $this->assertTrue(true);
        }

        #[TestWith([1, 2, 3])]
        public function testSignature(float $float, mixed $optional = null, mixed ...$rest): void {
          /**
           * @psalm-check-type-exact $float = float
           * @psalm-check-type-exact $optional = mixed
           * @psalm-check-type-exact $rest = array<array-key, mixed>
           */
          $this->assertTrue(true);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type            | Message                                                                                                                  |
      | TooFewArguments | Too few arguments for NS\MyTestCase::testMissing - expecting at least 2, but saw 1 provided by #[TestWith]:(list{list{1}}) |
    And I see no other errors

  Scenario: #[TestWith] narrows the parameters of trait and inherited tests
    Given I have the following code
      """
      use PHPUnit\Framework\Attributes\TestWith;

      trait Prices {
        #[TestWith([100])]
        public function testTrait(mixed $cents): void {
          /** @psalm-check-type-exact $cents = int */
          $this->assertTrue(true);
        }
      }

      abstract class BaseTestCase extends TestCase {
        #[TestWith(['a'])]
        public function testInherited(mixed $name): void {
          /** @psalm-check-type-exact $name = string */
          $this->assertTrue(true);
        }
      }

      final class FirstTest extends BaseTestCase {
        use Prices;
      }

      final class SecondTest extends BaseTestCase {
        use Prices;
      }
      """
    When I run Psalm
    Then I see no errors
