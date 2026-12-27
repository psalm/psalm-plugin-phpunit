Feature: Assertions

  Background:
    Given PHPUnit identifies as version "11.5.0"

  Scenario: assertNotEmpty removes null from the asserted value
    Given I have the following code
      """
      /** @psalm-immutable */
      final class Customer {
        public string $name = 'Ada';
      }

      final class MyTestCase extends TestCase {
        /** @psalm-pure */
        private function find(): ?Customer { return null; }

        public function testFinds(): void {
          $customer = $this->find();
          $this->assertNotEmpty($customer);
          $this->assertSame('Ada', $customer->name);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertNotEmpty narrows arrays and strings to non-empty types
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /** @param list<int>|null $list */
        public function testList(?array $list, string $string): void {
          self::assertNotEmpty($list);
          self::assertNotEmpty($string);
          /** @psalm-check-type-exact $list = non-empty-list<int> */
          /** @psalm-check-type-exact $string = non-falsy-string */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertNotEmpty on Countable objects is not a redundant condition
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /** @param \ArrayObject<int, string> $items */
        public function testCountable(\Countable $countable, \ArrayObject $items): void {
          $this->assertNotEmpty($countable);
          self::assertNotEmpty($items);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertSame with a null expectation suggests assertNull
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testNull(): void {
          $value = random_int(0, 1) ? 1 : null;
          $this->assertSame(null, $value);
          $this->assertNotSame(NULL, $value);
          self::assertSame(\null, $value);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                    | Message                                                 |
      | UnspecificNullAssertion | Use assertNull() instead of assertSame(null, ...)       |
      | UnspecificNullAssertion | Use assertNotNull() instead of assertNotSame(null, ...) |
      | UnspecificNullAssertion | Use assertNull() instead of assertSame(null, ...)       |
    And I see no other errors

  Scenario: assertSame with a boolean expectation suggests assertTrue and assertFalse
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testBool(): void {
          $flag = random_int(0, 1) === 1;
          $this->assertSame(true, $flag);
          $this->assertSame(false, $flag);
          $this->assertNotSame(true, $flag);
          self::assertNotSame(FALSE, $flag);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                       | Message                                                   |
      | UnspecificBooleanAssertion | Use assertTrue() instead of assertSame(true, ...)         |
      | UnspecificBooleanAssertion | Use assertFalse() instead of assertSame(false, ...)       |
      | UnspecificBooleanAssertion | Use assertNotTrue() instead of assertNotSame(true, ...)   |
      | UnspecificBooleanAssertion | Use assertNotFalse() instead of assertNotSame(false, ...) |
    And I see no other errors

  Scenario: assertSame and assertEquals with count() suggest assertCount
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testCount(): void {
          $lines = ['a', 'b', 'c'];
          $collection = new \ArrayObject($lines);
          $this->assertSame(3, count($lines));
          $this->assertEquals(3, \count($lines));
          $this->assertNotSame(2, count($lines));
          $this->assertNotEquals(2, count($lines));
          $this->assertSame(3, $collection->count());
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                     | Message                                                          |
      | UnspecificCountAssertion | Use assertCount() instead of assertSame(..., count(...))         |
      | UnspecificCountAssertion | Use assertCount() instead of assertEquals(..., count(...))       |
      | UnspecificCountAssertion | Use assertNotCount() instead of assertNotSame(..., count(...))   |
      | UnspecificCountAssertion | Use assertNotCount() instead of assertNotEquals(..., count(...)) |
      | UnspecificCountAssertion | Use assertCount() instead of assertSame(..., count(...))         |
    And I see no other errors

  Scenario: assertEquals with both arguments of the same scalar type suggests assertSame
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testScalars(): void {
          $int = random_int(0, 1);
          $text = (string) $int;
          $float = (float) $int;
          $flag = $int === 1;
          $choice = $int ? 'a' : 'b';
          $this->assertEquals(1, $int);
          $this->assertNotEquals($int, 2);
          self::assertEquals($int, $int);
          static::assertEquals($int, $int);
          \PHPUnit\Framework\Assert::assertEquals($int, $int);
          $this->assertEquals('a', $text);
          $this->assertNotEquals($text, strrev($text));
          $this->assertEquals($choice, $text);
          $this->assertEquals(0.5, $float);
          $this->assertEquals($float, $float);
          $this->assertEquals($flag, !$flag);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                      | Message                                                                             | Line |
      | UnspecificEqualsAssertion | Use assertSame() instead of assertEquals(), both arguments are of type int          | 12   |
      | UnspecificEqualsAssertion | Use assertNotSame() instead of assertNotEquals(), both arguments are of type int    | 13   |
      | UnspecificEqualsAssertion | Use assertSame() instead of assertEquals(), both arguments are of type int          | 14   |
      | UnspecificEqualsAssertion | Use assertSame() instead of assertEquals(), both arguments are of type int          | 15   |
      | UnspecificEqualsAssertion | Use assertSame() instead of assertEquals(), both arguments are of type int          | 16   |
      | UnspecificEqualsAssertion | Use assertSame() instead of assertEquals(), both arguments are of type string       | 17   |
      | UnspecificEqualsAssertion | Use assertNotSame() instead of assertNotEquals(), both arguments are of type string | 18   |
      | UnspecificEqualsAssertion | Use assertSame() instead of assertEquals(), both arguments are of type string       | 19   |
      | UnspecificEqualsAssertion | Use assertSame() instead of assertEquals(), both arguments are of type float        | 20   |
      | UnspecificEqualsAssertion | Use assertSame() instead of assertEquals(), both arguments are of type float        | 21   |
      | UnspecificEqualsAssertion | Use assertSame() instead of assertEquals(), both arguments are of type bool         | 22   |
    And I see no other errors

  Scenario: assertEquals with a boolean expectation suggests assertTrue and assertFalse
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testBool(): void {
          $flag = random_int(0, 1) === 1;
          $this->assertEquals(true, $flag);
          $this->assertEquals(FALSE, $flag);
          $this->assertNotEquals(true, $flag);
          self::assertNotEquals(false, $flag);
          $this->assertEquals(true, true);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                       | Message                                                     | Line |
      | UnspecificBooleanAssertion | Use assertTrue() instead of assertEquals(true, ...)         | 8    |
      | UnspecificBooleanAssertion | Use assertFalse() instead of assertEquals(false, ...)       | 9    |
      | UnspecificBooleanAssertion | Use assertNotTrue() instead of assertNotEquals(true, ...)   | 10   |
      | UnspecificBooleanAssertion | Use assertNotFalse() instead of assertNotEquals(false, ...) | 11   |
      | UnspecificBooleanAssertion | Use assertTrue() instead of assertEquals(true, ...)         | 12   |
    And I see no other errors

  Scenario: Assertion suggestions do not depend on the argument order
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testOrder(): void {
          $value = random_int(0, 1) ? 1 : null;
          $flag = random_int(0, 1) === 1;
          $int = random_int(0, 1);
          $lines = ['a', 'b', 'c'];
          $collection = new \ArrayObject($lines);
          $this->assertSame($value, null);
          $this->assertSame($flag, true);
          $this->assertEquals($flag, true);
          $this->assertSame(count($lines), 3);
          $this->assertNotEquals($collection->count(), 2);
          $this->assertEquals($int, true);
          $this->assertEquals($int ? true : null, true);
          $this->assertEquals($int, null);
          $this->assertSame(count($lines), '3');
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                       | Message                                                          | Line |
      | UnspecificNullAssertion    | Use assertNull() instead of assertSame(..., null)                | 12   |
      | UnspecificBooleanAssertion | Use assertTrue() instead of assertSame(..., true)                | 13   |
      | UnspecificBooleanAssertion | Use assertTrue() instead of assertEquals(..., true)              | 14   |
      | UnspecificCountAssertion   | Use assertCount() instead of assertSame(count(...), ...)         | 15   |
      | UnspecificCountAssertion   | Use assertNotCount() instead of assertNotEquals(count(...), ...) | 16   |
    And I see no other errors

  Scenario: assertEquals with different, mixed, nullable or non-scalar arguments is not reported
    Given the config suppresses the issue "NamedArgumentNotAllowed"
    And I have the following code
      """
      enum Suit: string {
        case Hearts = 'h';
      }

      final class MyTestCase extends TestCase {
        public function testOthers(): void {
          $int = random_int(0, 1);
          $text = (string) $int;
          $float = (float) $int;
          $maybeInt = $int ? 1 : null;
          $intOrText = $int ? 1 : 'a';
          $this->assertEquals(1, $text);
          $this->assertEquals(1, $float);
          $this->assertEquals(true, $int);
          $this->assertNotEquals(false, $text);
          $this->assertEquals(true, $int ? true : null);
          $this->assertEquals(0, $maybeInt);
          $this->assertEquals($maybeInt, $int);
          $this->assertEquals(null, $int);
          $this->assertEquals(1, $intOrText);
          $this->assertEquals($intOrText, $intOrText);
          $this->assertEquals(1, json_decode('1'));
          $this->assertEquals([1], [1]);
          $this->assertEquals(new \stdClass(), new \stdClass());
          $this->assertEquals(Suit::Hearts, Suit::Hearts);
          $this->assertEqualsWithDelta(1.0, $float, 0.1);
          $this->assertEqualsIgnoringCase('a', $text);
          $this->assertEquals(expected: 1, actual: $int);
          $this->assertEquals(...[1, $int]);
          $check = $this->assertEquals(...);
          $check(1, $int);
          $this->assertSame(1, $int);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertEquals suggestion is only reported at error level 1
    Given the error level is 2
    And I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testEquals(): void {
          $this->assertEquals(1, random_int(0, 1));
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertEquals suggestion can be suppressed in the config
    Given the config suppresses the plugin issue "UnspecificEqualsAssertion"
    And I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testEquals(): void {
          $this->assertEquals(1, random_int(0, 1));
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Assertions without a literal expectation or a plain count are not reported
    Given the config suppresses the issue "NamedArgumentNotAllowed"
    And I have the following code
      """
      /** @psalm-immutable */
      final class Bag {
        /** @psalm-pure */
        public function count(): int { return 1; }
      }

      final class MyTestCase extends TestCase {
        private const NOTHING = null;

        private function maybe(): ?int {
          return random_int(0, 1) ? 1 : null;
        }

        public function testOthers(): void {
          $flag = random_int(0, 1) === 1;
          $lines = [['a'], ['b']];
          $this->assertNull($this->maybe());
          $this->assertTrue($flag);
          $this->assertCount(2, $lines);
          $this->assertSame(1, $this->maybe());
          $this->assertSame(self::NOTHING, $this->maybe());
          $this->assertEquals(null, $this->maybe());
          $this->assertSame(2, count($lines, COUNT_RECURSIVE));
          $this->assertSame(2, (new Bag())->count());
          $this->assertSame(2, strlen('ab'));
          $this->assertNotSame('2', count($lines));
          $this->assertSame(message: 'no', actual: $this->maybe(), expected: null);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: count() that is not the global function is not reported
    Given I have the following code
      """
      use function strlen as count;

      final class MyTestCase extends TestCase {
        public function testAliasedCount(): void {
          $this->assertSame(2, count('ab'));
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: count() declared in the test namespace is not reported
    Given I have the following code
      """
      /** @psalm-pure */
      function count(string $text): int {
        return strlen($text);
      }

      final class MyTestCase extends TestCase {
        public function testNamespacedCount(): void {
          $this->assertSame(2, count('ab'));
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Assertion suggestions can be suppressed
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testSuppressed(): void {
          $value = random_int(0, 1) ? 1 : null;
          $flag = random_int(0, 1) === 1;
          $lines = ['a'];
          /** @psalm-suppress UnspecificNullAssertion */
          $this->assertSame(null, $value);
          /** @psalm-suppress UnspecificBooleanAssertion */
          $this->assertSame(true, $flag);
          /** @psalm-suppress UnspecificCountAssertion */
          $this->assertSame(1, count($lines));
          /** @psalm-suppress UnspecificEqualsAssertion */
          $this->assertEquals(1, random_int(0, 1));
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Psalter replaces assertEquals() with assertSame()
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testEquals(): void {
          $int = random_int(0, 1);
          $text = (string) $int;
          $this->assertEquals(1, $int);
          self::assertNotEquals($int, 2);
          static::assertEquals('a', $text, 'The text must match');
          $this->assertNotEquals($text, strrev($text), 'Must differ');
        }
      }
      """
    When I run Psalter with the issues "UnspecificEqualsAssertion"
    Then the code is
      """
      final class MyTestCase extends TestCase {
        public function testEquals(): void {
          $int = random_int(0, 1);
          $text = (string) $int;
          $this->assertSame(1, $int);
          self::assertNotSame($int, 2);
          static::assertSame('a', $text, 'The text must match');
          $this->assertNotSame($text, strrev($text), 'Must differ');
        }
      }
      """

  Scenario: Psalter replaces assertSame(null|true|false) with the dedicated assertion
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testDedicated(): void {
          $value = random_int(0, 1) ? 1 : null;
          $flag = random_int(0, 1) === 1;
          $this->assertSame(null, $value);
          $this->assertNotSame($value, null);
          self::assertSame(true, $flag);
          self::assertNotSame($flag, true);
          $this->assertSame(false, $flag, 'Must be false');
          $this->assertNotSame($flag, false, 'Must not be false');
          $this->assertEquals(true, $flag);
          $this->assertNotEquals(false, $flag);
        }
      }
      """
    When I run Psalter with the issues "UnspecificNullAssertion,UnspecificBooleanAssertion"
    Then the code is
      """
      final class MyTestCase extends TestCase {
        public function testDedicated(): void {
          $value = random_int(0, 1) ? 1 : null;
          $flag = random_int(0, 1) === 1;
          $this->assertNull($value);
          $this->assertNotNull($value);
          self::assertTrue($flag);
          self::assertNotTrue($flag);
          $this->assertFalse($flag, 'Must be false');
          $this->assertNotFalse($flag, 'Must not be false');
          $this->assertTrue($flag);
          $this->assertNotFalse($flag);
        }
      }
      """

  Scenario: Psalter fixes only the requested assertion issue
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testRequested(): void {
          $value = random_int(0, 1) ? 1 : null;
          $int = random_int(0, 1);
          $this->assertSame(null, $value);
          $this->assertEquals(1, $int);
        }
      }
      """
    When I run Psalter with the issues "UnspecificNullAssertion"
    Then the code is
      """
      final class MyTestCase extends TestCase {
        public function testRequested(): void {
          $value = random_int(0, 1) ? 1 : null;
          $int = random_int(0, 1);
          $this->assertNull($value);
          $this->assertEquals(1, $int);
        }
      }
      """

  Scenario: Psalter fixes the assertion issues with all
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testAll(): void {
          $value = random_int(0, 1) ? 1 : null;
          $flag = random_int(0, 1) === 1;
          $int = random_int(0, 1);
          $items = ['a', 'b'];
          $this->assertSame(null, $value);
          $this->assertEquals(true, $flag);
          $this->assertEquals(1, $int);
          $this->assertSame(2, count($items));
        }
      }
      """
    When I run Psalter with the issues "all"
    Then the code is
      """
      final class MyTestCase extends TestCase {
        public function testAll(): void {
          $value = random_int(0, 1) ? 1 : null;
          $flag = random_int(0, 1) === 1;
          $int = random_int(0, 1);
          $items = ['a', 'b'];
          $this->assertNull($value);
          $this->assertTrue($flag);
          $this->assertSame(1, $int);
          $this->assertCount(2, $items);
        }
      }
      """

  Scenario: Psalter keeps a suppressed assertion issue
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @psalm-suppress UnspecificEqualsAssertion
         */
        public function testSuppressed(): void {
          $int = random_int(0, 1);
          $this->assertEquals(1, $int);
        }
      }
      """
    When I run Psalter with the issues "UnspecificEqualsAssertion"
    Then the code is
      """
      final class MyTestCase extends TestCase {
        /**
         * @psalm-suppress UnspecificEqualsAssertion
         */
        public function testSuppressed(): void {
          $int = random_int(0, 1);
          $this->assertEquals(1, $int);
        }
      }
      """

  Scenario: Psalter keeps an assertion issue suppressed in the config
    Given the config suppresses the plugin issue "UnspecificEqualsAssertion"
    And I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testConfigSuppressed(): void {
          $int = random_int(0, 1);
          $this->assertEquals(1, $int);
        }
      }
      """
    When I run Psalter with the issues "UnspecificEqualsAssertion"
    Then the code is
      """
      final class MyTestCase extends TestCase {
        public function testConfigSuppressed(): void {
          $int = random_int(0, 1);
          $this->assertEquals(1, $int);
        }
      }
      """

  Scenario: Psalter fixes assertions reported as info below error level 1
    Given the error level is 2
    And I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testLevel(): void {
          $int = random_int(0, 1);
          $this->assertEquals(1, $int);
        }
      }
      """
    When I run Psalter with the issues "UnspecificEqualsAssertion"
    Then the code is
      """
      final class MyTestCase extends TestCase {
        public function testLevel(): void {
          $int = random_int(0, 1);
          $this->assertSame(1, $int);
        }
      }
      """

  Scenario: Psalter fixes multi-line assertions
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testMultiLine(): void {
          $value = random_int(0, 1) ? 1 : null;
          $flag = random_int(0, 1) === 1;
          $int = random_int(0, 1);
          $this->assertSame(
            null,
            $value,
          );
          $this->assertNotSame(
            $flag,
            true,
          );
          $this->assertEquals(
            1,
            $int,
          );
        }
      }
      """
    When I run Psalter with the issues "UnspecificNullAssertion,UnspecificBooleanAssertion,UnspecificEqualsAssertion"
    Then the code is
      """
      final class MyTestCase extends TestCase {
        public function testMultiLine(): void {
          $value = random_int(0, 1) ? 1 : null;
          $flag = random_int(0, 1) === 1;
          $int = random_int(0, 1);
          $this->assertNull(
            $value,
          );
          $this->assertNotTrue(
            $flag,
          );
          $this->assertSame(
            1,
            $int,
          );
        }
      }
      """

  Scenario: Psalter keeps assertion callables passed to array_map()
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testCallable(): void {
          array_map([$this, 'assertEquals'], [1, 2], [1, 2]);
        }
      }
      """
    When I run Psalter with the issues "UnspecificEqualsAssertion"
    Then the code is
      """
      final class MyTestCase extends TestCase {
        public function testCallable(): void {
          array_map([$this, 'assertEquals'], [1, 2], [1, 2]);
        }
      }
      """

  Scenario: Psalter keeps assertions on a receiver that may not be a test case
    Given I have the following code
      """
      final class Helper {
        public function assertSame(mixed $expected, mixed $actual): void {
          if ($expected !== $actual) {
            throw new \RuntimeException('Not the same');
          }
        }
      }

      final class MyTestCase extends TestCase {
        public function check(MyTestCase|Helper $receiver, ?int $value): void {
          $receiver->assertSame(null, $value);
        }

        public function testNull(): void {
          $value = random_int(0, 1) ? 1 : null;
          $this->assertSame(null, $value);
        }
      }
      """
    When I run Psalter with the issues "UnspecificNullAssertion"
    Then the code is
      """
      final class Helper {
        public function assertSame(mixed $expected, mixed $actual): void {
          if ($expected !== $actual) {
            throw new \RuntimeException('Not the same');
          }
        }
      }

      final class MyTestCase extends TestCase {
        public function check(MyTestCase|Helper $receiver, ?int $value): void {
          $receiver->assertSame(null, $value);
        }

        public function testNull(): void {
          $value = random_int(0, 1) ? 1 : null;
          $this->assertNull($value);
        }
      }
      """

  Scenario: Psalter keeps static assertions on a class-string that may not be a test case
    Given I have the following code
      """
      final class StaticHelper {
        public static function assertSame(mixed $expected, mixed $actual): void {
          if ($expected !== $actual) {
            throw new \RuntimeException('Not the same');
          }
        }
      }

      final class MyTestCase extends TestCase {
        /**
         * @param class-string<MyTestCase>|class-string<StaticHelper> $receiver
         */
        public static function check(string $receiver, ?int $value): void {
          $receiver::assertSame(null, $value);
        }

        public function testNull(): void {
          $value = random_int(0, 1) ? 1 : null;
          self::assertSame(null, $value);
        }
      }
      """
    When I run Psalter with the issues "UnspecificNullAssertion"
    Then the code is
      """
      final class StaticHelper {
        public static function assertSame(mixed $expected, mixed $actual): void {
          if ($expected !== $actual) {
            throw new \RuntimeException('Not the same');
          }
        }
      }

      final class MyTestCase extends TestCase {
        /**
         * @param class-string<MyTestCase>|class-string<StaticHelper> $receiver
         */
        public static function check(string $receiver, ?int $value): void {
          $receiver::assertSame(null, $value);
        }

        public function testNull(): void {
          $value = random_int(0, 1) ? 1 : null;
          self::assertNull($value);
        }
      }
      """

  Scenario: Psalter fixes assertions on a templated test case receiver
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @template T of MyTestCase
         * @param T $testCase
         */
        public function check(MyTestCase $testCase, ?int $value): void {
          $testCase->assertSame(null, $value);
        }
      }
      """
    When I run Psalter with the issues "UnspecificNullAssertion"
    Then the code is
      """
      final class MyTestCase extends TestCase {
        /**
         * @template T of MyTestCase
         * @param T $testCase
         */
        public function check(MyTestCase $testCase, ?int $value): void {
          $testCase->assertNull($value);
        }
      }
      """

  Scenario: Psalter replaces count comparisons with assertCount()
    Given I have the following code
      """
      use function count as total;

      final class MyTestCase extends TestCase {
        public function testCount(): void {
          $items = array_fill(0, random_int(1, 5), 'a');
          $object = new \ArrayObject($items);
          $expected = random_int(1, 5);
          $this->assertSame(3, count($items));
          self::assertSame(\count($items), 3);
          self::assertSame(3, total($items));
          static::assertNotSame(3, count($items), 'Must differ');
          $this->assertEquals($expected, count($items));
          $this->assertNotEquals(count($items), $expected, "Not $expected");
          $this->assertSame(3, $object->count());
          $this->assertSame($object->count(), $expected, 'Object ' . $expected);
          $this->assertSame(3, (clone $object)->count());
          $this->assertSame(count($items, ), 3, );
          $this->assertSame((count($items)), (3));
          $this->assertSame(3, count($items), strrev('Array'));
          $this->assertSame(
            // expected
            3,
            // actual
            $object
              ->count(), // after
            'Multi-line',
          );
          $this->assertSame(
            count($items),
            3,
            'Message', // why
          );
        }
      }
      """
    When I run Psalter with the issues "UnspecificCountAssertion"
    And I run Psalter with the issues "UnspecificCountAssertion"
    Then the code is
      """
      use function count as total;

      final class MyTestCase extends TestCase {
        public function testCount(): void {
          $items = array_fill(0, random_int(1, 5), 'a');
          $object = new \ArrayObject($items);
          $expected = random_int(1, 5);
          $this->assertCount(3, $items);
          self::assertCount(3, $items);
          self::assertCount(3, $items);
          static::assertNotCount(3, $items, 'Must differ');
          $this->assertCount($expected, $items);
          $this->assertNotCount($expected, $items, "Not $expected");
          $this->assertCount(3, $object);
          $this->assertCount($expected, $object, 'Object ' . $expected);
          $this->assertCount(3, (clone $object));
          $this->assertCount(3, $items, );
          $this->assertCount((3), ($items));
          $this->assertCount(3, $items, strrev('Array'));
          $this->assertCount(
            // expected
            3,
            // actual
            $object, // after
            'Multi-line',
          );
          $this->assertCount(
            3,
            $items,
            'Message', // why
          );
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Psalter keeps count comparisons that assertCount() may not be equivalent to
    Given I have the following code
      """
      final class Bag implements \Countable {
        public int $reads = 0;

        #[\Override]
        public function count(): int {
          return ++$this->reads;
        }
      }

      final class Text implements \Countable {
        /**
         * @return int|string
         */
        #[\ReturnTypeWillChange]
        public function count() {
          return '1';
        }
      }

      final class MyTestCase extends TestCase {
        /**
         * @param list<int>|null $nullable
         * @param array<int>|\Iterator<int, int> $iterable
         */
        public function check(mixed $mixed, ?array $nullable, array|\Iterator $iterable): void {
          $this->assertSame(3, count($mixed));
          $this->assertSame(3, count($nullable));
          $this->assertSame(3, count($iterable));
        }

        public function testOrder(): void {
          $items = ['a'];
          $object = new \ArrayObject($items);
          $bag = new Bag();
          $this->assertSame(count($items), array_push($items, 'b'));
          $this->assertSame(count($items), count(array_reverse($items)));
          $this->assertSame($bag->count(), $bag->reads);
          $this->assertSame(1, count($object), (string) $object->offsetUnset(0));
          $this->assertSame(1, count(/* why */ $items));
          $this->assertSame(1, $object /* why */ ->count());
          $this->assertSame(/* actual */ count($items), 1);
          $this->assertSame(
            count($items), // actual
            1,
          );
          $this->assertSame(count($items), 1 /* expected */);
          $this->assertSame(1, (new Text())->count());
        }

        public function testMessage(\ArrayObject $object, \Stringable $message): void {
          $this->assertSame(1, count($object), $message);
          $this->assertSame(1, count($object), 'Items: ' . $message);
          $this->assertSame(1, count($object), "Items: $message");
          $this->assertSame(1, count($object), $this->magic);
        }
      }
      """
    When I run Psalter with the issues "UnspecificCountAssertion"
    Then the code is
      """
      final class Bag implements \Countable {
        public int $reads = 0;

        #[\Override]
        public function count(): int {
          return ++$this->reads;
        }
      }

      final class Text implements \Countable {
        /**
         * @return int|string
         */
        #[\ReturnTypeWillChange]
        public function count() {
          return '1';
        }
      }

      final class MyTestCase extends TestCase {
        /**
         * @param list<int>|null $nullable
         * @param array<int>|\Iterator<int, int> $iterable
         */
        public function check(mixed $mixed, ?array $nullable, array|\Iterator $iterable): void {
          $this->assertSame(3, count($mixed));
          $this->assertSame(3, count($nullable));
          $this->assertSame(3, count($iterable));
        }

        public function testOrder(): void {
          $items = ['a'];
          $object = new \ArrayObject($items);
          $bag = new Bag();
          $this->assertSame(count($items), array_push($items, 'b'));
          $this->assertSame(count($items), count(array_reverse($items)));
          $this->assertSame($bag->count(), $bag->reads);
          $this->assertSame(1, count($object), (string) $object->offsetUnset(0));
          $this->assertSame(1, count(/* why */ $items));
          $this->assertSame(1, $object /* why */ ->count());
          $this->assertSame(/* actual */ count($items), 1);
          $this->assertSame(
            count($items), // actual
            1,
          );
          $this->assertSame(count($items), 1 /* expected */);
          $this->assertSame(1, (new Text())->count());
        }

        public function testMessage(\ArrayObject $object, \Stringable $message): void {
          $this->assertSame(1, count($object), $message);
          $this->assertSame(1, count($object), 'Items: ' . $message);
          $this->assertSame(1, count($object), "Items: $message");
          $this->assertSame(1, count($object), $this->magic);
        }
      }
      """

  Scenario: Psalter keeps a count comparison of a trait that only some of its classes could change
    Given I have the following code
      """
      final class Query {
        public function count(): int {
          return 1;
        }
      }

      trait CountsItems {
        public function testCount(): void {
          $this->assertSame(1, $this->items()->count());
          $this->assertSame($this->items()->count(), 1);
        }
      }

      final class ObjectTestCase extends TestCase {
        use CountsItems;

        private function items(): \ArrayObject {
          return new \ArrayObject([1]);
        }
      }

      final class QueryTestCase extends TestCase {
        use CountsItems;

        private function items(): Query {
          return new Query();
        }
      }
      """
    When I run Psalter with the issues "UnspecificCountAssertion"
    Then the code is
      """
      final class Query {
        public function count(): int {
          return 1;
        }
      }

      trait CountsItems {
        public function testCount(): void {
          $this->assertSame(1, $this->items()->count());
          $this->assertSame($this->items()->count(), 1);
        }
      }

      final class ObjectTestCase extends TestCase {
        use CountsItems;

        private function items(): \ArrayObject {
          return new \ArrayObject([1]);
        }
      }

      final class QueryTestCase extends TestCase {
        use CountsItems;

        private function items(): Query {
          return new Query();
        }
      }
      """

  Scenario: Psalter keeps count comparisons that are suppressed
    Given I have the following code
      """
      final class MethodTestCase extends TestCase {
        /**
         * @psalm-suppress UnspecificCountAssertion
         */
        public function testCount(): void {
          $this->assertSame(1, count(['a']));
        }
      }

      /**
       * @psalm-suppress UnspecificCountAssertion
       */
      final class ClassTestCase extends TestCase {
        public function testCount(): void {
          $this->assertSame(1, count(['a']));
        }
      }
      """
    When I run Psalter with the issues "UnspecificCountAssertion"
    Then the code is
      """
      final class MethodTestCase extends TestCase {
        /**
         * @psalm-suppress UnspecificCountAssertion
         */
        public function testCount(): void {
          $this->assertSame(1, count(['a']));
        }
      }

      /**
       * @psalm-suppress UnspecificCountAssertion
       */
      final class ClassTestCase extends TestCase {
        public function testCount(): void {
          $this->assertSame(1, count(['a']));
        }
      }
      """

  Scenario: Psalter keeps count comparisons suppressed in the config
    Given the config suppresses the plugin issue "UnspecificCountAssertion"
    And I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testCount(): void {
          $this->assertSame(1, count(['a']));
        }
      }
      """
    When I run Psalter with the issues "UnspecificCountAssertion"
    Then the code is
      """
      final class MyTestCase extends TestCase {
        public function testCount(): void {
          $this->assertSame(1, count(['a']));
        }
      }
      """

  Scenario: Psalter keeps assertions of a trait that another class resolves to its own method
    Given I have the following code
      """
      final class Helper {
        use Asserts;

        public static function assertSame(mixed $expected, mixed $actual): void {}

        public static function assertEquals(mixed $expected, mixed $actual): void {}
      }

      trait Asserts {
        public static function check(?int $value, bool $flag, int $int): void {
          self::assertSame(1, count([1]));
          self::assertSame(null, $value);
          self::assertSame($flag, true);
          self::assertEquals(1, $int);
        }
      }

      final class MyTestCase extends TestCase {
        use Asserts;
      }
      """
    When I run Psalter with the issues "UnspecificCountAssertion,UnspecificNullAssertion,UnspecificBooleanAssertion,UnspecificEqualsAssertion"
    Then the code is
      """
      final class Helper {
        use Asserts;

        public static function assertSame(mixed $expected, mixed $actual): void {}

        public static function assertEquals(mixed $expected, mixed $actual): void {}
      }

      trait Asserts {
        public static function check(?int $value, bool $flag, int $int): void {
          self::assertSame(1, count([1]));
          self::assertSame(null, $value);
          self::assertSame($flag, true);
          self::assertEquals(1, $int);
        }
      }

      final class MyTestCase extends TestCase {
        use Asserts;
      }
      """
