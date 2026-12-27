Feature: Assertions

  Background:
    Given PHPUnit identifies as version "12.0.0"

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
    Then I see these errors
      | Type                       | Message                                        |
      | UnspecificEmptyAssertion   | Use assertNotNull() instead of assertNotEmpty() |
    And I see no other errors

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

  Scenario: count() as the expected value does not suggest assertCount
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /** @param list<string> $templates */
        #[\PHPUnit\Framework\Attributes\TestWith([['a', 'b'], '<form><form>'])]
        public function testForms(array $templates, string $html): void {
          $this->assertSame(count($templates), substr_count($html, '<form'));
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: count() as the first argument suggests assertCount only for an int literal or another count()
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        private const TWO = 2;

        public function testOrder(): void {
          $int = random_int(0, 5);
          $two = 2;
          $lines = array_fill(0, random_int(1, 5), 'a');
          $collection = new \ArrayObject($lines);
          $this->assertSame(count($lines), $int);
          $this->assertNotSame($collection->count(), $int);
          $this->assertSame(count($lines), $two);
          $this->assertSame(count($lines), self::TWO);
          $this->assertEquals(count($lines), $int);
          $this->assertNotEquals(count($lines), $int);
          $this->assertSame($int, count($lines));
          $this->assertNotSame(count($lines), 2);
          $this->assertEquals(count($lines), 2);
          $this->assertNotSame(count($lines), -1);
          $this->assertSame(count($lines), $collection->count());
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                      | Message                                                                          | Line |
      | UnspecificEqualsAssertion | Use assertSame() instead of assertEquals(), both arguments are of type int       | 17   |
      | UnspecificEqualsAssertion | Use assertNotSame() instead of assertNotEquals(), both arguments are of type int | 18   |
      | UnspecificCountAssertion  | Use assertCount() instead of assertSame(..., count(...))                         | 19   |
      | UnspecificCountAssertion  | Use assertNotCount() instead of assertNotSame(count(...), ...)                   | 20   |
      | UnspecificCountAssertion  | Use assertCount() instead of assertEquals(count(...), ...)                       | 21   |
      | UnspecificCountAssertion  | Use assertNotCount() instead of assertNotSame(count(...), ...)                   | 22   |
      | UnspecificCountAssertion  | Use assertCount() instead of assertSame(count(...), ...)                         | 23   |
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
      final class MyTestCase extends TestCase {
        public function testCount(): void {
          $items = array_fill(0, random_int(1, 5), 'a');
          $object = new \ArrayObject($items);
          $expected = random_int(1, 5);
          $this->assertSame(3, count($items));
          self::assertSame($expected, \count($items, ), 'Message');
          static::assertNotSame(3, count($items));
          $this->assertEquals(3, $object->count());
          $this->assertNotEquals(3, (clone $object)->count());
          $this->assertSame(
            3, count(
              $items
            ), // items
          );
          $this->assertSame(
            3,
            $object
              ->count(),
            'Message', // why
          );
        }
      }
      """
    When I run Psalter with the issues "UnspecificCountAssertion"
    Then the code is
      """
      final class MyTestCase extends TestCase {
        public function testCount(): void {
          $items = array_fill(0, random_int(1, 5), 'a');
          $object = new \ArrayObject($items);
          $expected = random_int(1, 5);
          $this->assertCount(3, $items);
          self::assertCount($expected, $items, 'Message');
          static::assertNotCount(3, $items);
          $this->assertCount(3, $object);
          $this->assertNotCount(3, (clone $object));
          $this->assertCount(
            3, $items, // items
          );
          $this->assertCount(
            3,
            $object,
            'Message', // why
          );
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Psalter keeps count comparisons other than the usual ones, and suppressed ones
    Given I have the following code
      """
      trait ComparesCounts {
        public function check(): void {
          TestCase::assertSame(3, count([1, 2]));
        }
      }

      final class MyTestCase extends TestCase {
        use ComparesCounts;

        /**
         * @param list<int>|null $nullable
         * @param array<int>|\Iterator<int, int> $iterable
         * @param list<int> $items
         */
        public function check(mixed $mixed, ?array $nullable, array|\Iterator $iterable, array $items): void {
          $this->assertSame(3, count($mixed));
          $this->assertSame(3, count($nullable));
          $this->assertSame(3, count($iterable));
          $this->assertSame(count($items), 3);
          $this->assertSame(3, /* items */ count($items));
          $this->assertSame(3, count($items /* items */));
        }

        /**
         * @param list<int> $items
         * @psalm-suppress UnspecificCountAssertion
         */
        public function suppressed(array $items): void {
          $this->assertSame(3, count($items));
        }

        /**
         * @param list<int> $items
         */
        public function control(array $items): void {
          $this->assertSame(3, count($items));
        }
      }
      """
    When I run Psalter with the issues "UnspecificCountAssertion"
    Then the code is
      """
      trait ComparesCounts {
        public function check(): void {
          TestCase::assertSame(3, count([1, 2]));
        }
      }

      final class MyTestCase extends TestCase {
        use ComparesCounts;

        /**
         * @param list<int>|null $nullable
         * @param array<int>|\Iterator<int, int> $iterable
         * @param list<int> $items
         */
        public function check(mixed $mixed, ?array $nullable, array|\Iterator $iterable, array $items): void {
          $this->assertSame(3, count($mixed));
          $this->assertSame(3, count($nullable));
          $this->assertSame(3, count($iterable));
          $this->assertSame(count($items), 3);
          $this->assertSame(3, /* items */ count($items));
          $this->assertSame(3, count($items /* items */));
        }

        /**
         * @param list<int> $items
         * @psalm-suppress UnspecificCountAssertion
         */
        public function suppressed(array $items): void {
          $this->assertSame(3, count($items));
        }

        /**
         * @param list<int> $items
         */
        public function control(array $items): void {
          $this->assertCount(3, $items);
        }
      }
      """

  Scenario: assertEmpty with one possible falsy value suggests a precise assertion
    Given I have the following code
      """
      final class Item {}

      final class MyTestCase extends TestCase {
        /**
         * @param ''|'a' $empty
         * @param non-empty-string $zero
         * @param list<int> $list
         * @param non-decimal-int-string $word
         */
        public function check(?Item $item, bool $flag, Item|false $found, int $int, string $empty, string $zero, array $list, string $word): void {
          self::assertEmpty($item);
          self::assertEmpty($flag);
          self::assertEmpty($found);
          self::assertEmpty($int);
          self::assertEmpty($empty);
          self::assertEmpty($zero);
          self::assertEmpty($list);
          self::assertEmpty($word);
        }

        public function receivers(MyTestCase|Helper $union, ?MyTestCase $nullable, ?Item $item): void {
          $union->assertEmpty($item);
          $nullable?->assertEmpty($item);
        }
      }

      final class Helper {
        public function assertEmpty(mixed $actual): void { echo 1; }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                     | Message                                           | Line |
      | UnspecificEmptyAssertion | Use assertNull() instead of assertEmpty()         | 15   |
      | UnspecificEmptyAssertion | Use assertFalse() instead of assertEmpty()        | 16   |
      | UnspecificEmptyAssertion | Use assertFalse() instead of assertEmpty()        | 17   |
      | UnspecificEmptyAssertion | Use assertSame(0, ...) instead of assertEmpty()   | 18   |
      | UnspecificEmptyAssertion | Use assertSame('', ...) instead of assertEmpty()  | 19   |
      | UnspecificEmptyAssertion | Use assertSame('0', ...) instead of assertEmpty() | 20   |
      | UnspecificEmptyAssertion | Use assertCount(0, ...) instead of assertEmpty()  | 21   |
      | UnspecificEmptyAssertion | Use assertSame('', ...) instead of assertEmpty()  | 22   |
      | UnspecificEmptyAssertion | Use assertNull() instead of assertEmpty()         | 26   |
      | UnspecificEmptyAssertion | Use assertNull() instead of assertEmpty()         | 27   |
    And I see no other errors

  Scenario: assertNotEmpty with one possible falsy value suggests a precise assertion
    Given I have the following code
      """
      final class Item {}

      final class MyTestCase extends TestCase {
        /** @param non-decimal-int-string $word */
        public function check(?Item $item, bool $flag, Item|false $found, int $int, int|true $enabled, string $word): void {
          self::assertNotEmpty($item);
          self::assertNotEmpty($flag);
          self::assertNotEmpty($found);
          self::assertNotEmpty($int);
          self::assertNotEmpty($enabled);
          self::assertNotEmpty($word);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                     | Message                                               | Line |
      | UnspecificEmptyAssertion | Use assertNotNull() instead of assertNotEmpty()       | 10   |
      | UnspecificEmptyAssertion | Use assertTrue() instead of assertNotEmpty()          | 11   |
      | UnspecificEmptyAssertion | Use assertNotFalse() instead of assertNotEmpty()      | 12   |
      | UnspecificEmptyAssertion | Use assertNotSame(0, ...) instead of assertNotEmpty() | 13   |
      | UnspecificEmptyAssertion | Use assertNotSame(0, ...) instead of assertNotEmpty() | 14   |
    And I see no other errors

  Scenario: values that are never empty do not prevent an assertNull suggestion
    Given I have the following code
      """
      final class Item {}
      enum Status { case Active; }

      final class MyTestCase extends TestCase {
        /**
         * @template T of Item|null
         * @param T $template
         * @param (\Closure(): void)|null $closure
         */
        public function check(?Item $item, ?Status $status, ?\Closure $closure, mixed $template): void {
          self::assertEmpty($item);
          self::assertEmpty($status);
          self::assertEmpty($closure);
          self::assertEmpty($template);
        }

        public function branch(bool $flag): void {
          if ($flag) {
            $created = new Item();
          }

          self::assertEmpty($created);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                      | Message                                                     | Line |
      | UnspecificEmptyAssertion  | Use assertNull() instead of assertEmpty()                   | 15   |
      | UnspecificEmptyAssertion  | Use assertNull() instead of assertEmpty()                   | 16   |
      | UnspecificEmptyAssertion  | Use assertNull() instead of assertEmpty()                   | 17   |
      | UnspecificEmptyAssertion  | Use assertNull() instead of assertEmpty()                   | 18   |
      | UnspecificEmptyAssertion  | Use assertNull() instead of assertEmpty()                   | 26   |
      | PossiblyUndefinedVariable | Possibly undefined variable $created, first seen on line 23 | 26   |
    And I see no other errors

  Scenario: an UnspecificEmptyAssertion can be suppressed in a docblock
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /** @psalm-suppress UnspecificEmptyAssertion */
        public function check(?int $value, bool $flag): void {
          self::assertNotEmpty($flag);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: an UnspecificEmptyAssertion can be suppressed in the config
    Given the config suppresses the plugin issue "UnspecificEmptyAssertion"
    And I have the following code
      """
      final class MyTestCase extends TestCase {
        public function check(bool $flag): void {
          self::assertEmpty($flag);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertEmpty is not reported without a single precise replacement
    Given I have the following code
      """
      use function count as size;

      /** @api */
      class Open {}

      /**
       * @api
       * @final
       */
      class DocblockFinal {}

      final class Bag implements \Countable {
        /** @psalm-mutation-free */
        #[\Override]
        public function count(): int { return 0; }
      }

      final class MyTestCase extends TestCase {
        public function check(string $string, float $float, mixed $mixed, ?int $int, ?string $text, ?array $array, iterable $iterable): void {
          self::assertEmpty($string);
          self::assertEmpty($float);
          self::assertEmpty($mixed);
          self::assertEmpty($int);
          self::assertEmpty($text);
          self::assertEmpty($array);
          self::assertEmpty($iterable);
        }

        /**
         * @param null $null
         * @param array{} $nothing
         */
        public function alwaysFalsy(mixed $null, array $nothing): void {
          self::assertEmpty($null);
          self::assertEmpty($nothing);
        }

        public function objects(?Open $open, ?DocblockFinal $final, ?Bag $bag, ?\DateTimeImmutable $date, ?\Stringable $stringable): void {
          self::assertEmpty($open);
          self::assertEmpty($final);
          self::assertEmpty($bag);
          self::assertEmpty($date);
          self::assertEmpty($stringable);
        }

        /** @param list<int> $list */
        public function syntax(array $list, bool $flag): void {
          self::assertEmpty($list[0]);
          self::assertEmpty(count($list));
          self::assertEmpty(size($list));
          self::assertEmpty(actual: $flag);
          self::assertEmpty(...[$flag]);
          array_map(self::assertEmpty(...), $list);
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                    | Message                                                            |
      | NamedArgumentNotAllowed | Method NS\MyTestCase::assertEmpty called with named argument actual |
    And I see no other errors

  Scenario: assertNotEmpty keeps its narrowing where no replacement gives it
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param list<int> $list
         * @param int<0, max> $count
         * @param non-empty-string $text
         * @param ''|'a' $letter
         */
        public function check(array $list, int $count, string $text, string $letter): void {
          self::assertNotEmpty($list);
          self::assertNotEmpty($count);
          self::assertNotEmpty($text);
          self::assertNotEmpty($letter);
          self::narrowed($list, $count, $text, $letter);
        }

        /**
         * @param non-empty-list<int> $list
         * @param positive-int $count
         * @param non-falsy-string $text
         * @param 'a' $letter
         */
        private static function narrowed(array $list, int $count, string $text, string $letter): void { echo 1; }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Psalter fixes assertEmpty and assertNotEmpty
    Given I have the following code
      """
      final class Item {}

      final class MyTestCase extends TestCase {
        /**
         * @param ''|'a' $empty
         * @param non-empty-string $zero
         * @param list<int> $list
         */
        public function check(?Item $item, bool $flag, Item|false $found, int $int, string $empty, string $zero, array $list): void {
          self::assertEmpty($item);
          self::assertEmpty($flag, 'flag');
          self::assertEmpty($found);
          self::assertEmpty($int, 'int');
          self::assertEmpty($empty);
          $this->assertEmpty($zero);
          static::assertEmpty(
            // the list
            $list,
            'list',
          );
        }

        public function not(?Item $item, bool $flag, Item|false $found, int $int): void {
          self::assertNotEmpty($item);
          self::assertNotEmpty/* flag */($flag);
          self::assertNotEmpty($found);
          self::assertNotEmpty($int, 'int');
        }
      }
      """
    When I run Psalter with the issues "UnspecificEmptyAssertion"
    Then the code is
      """
      final class Item {}

      final class MyTestCase extends TestCase {
        /**
         * @param ''|'a' $empty
         * @param non-empty-string $zero
         * @param list<int> $list
         */
        public function check(?Item $item, bool $flag, Item|false $found, int $int, string $empty, string $zero, array $list): void {
          self::assertNull($item);
          self::assertFalse($flag, 'flag');
          self::assertFalse($found);
          self::assertSame(0, $int, 'int');
          self::assertSame('', $empty);
          $this->assertSame('0', $zero);
          static::assertCount(
            // the list
            0, $list,
            'list',
          );
        }

        public function not(?Item $item, bool $flag, Item|false $found, int $int): void {
          self::assertNotNull($item);
          self::assertTrue/* flag */($flag);
          self::assertNotFalse($found);
          self::assertNotSame(0, $int, 'int');
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Psalter fixes only the plain empty assertions
    Given I have the following code
      """
      trait Asserting {
        public function inTrait(bool $flag): void {
          self::assertEmpty($flag);
        }
      }

      final class MyTestCase extends TestCase {
        use Asserting;

        public function check(MyTestCase|Helper $union, ?MyTestCase $nullable, bool $maybe, bool $suppressed, bool $changing, bool $flag): void {
          $union->assertEmpty($maybe);
          $nullable?->assertEmpty($maybe);
          /** @psalm-suppress UnspecificEmptyAssertion */
          self::assertEmpty($suppressed);
          $value = $changing;
          for ($i = 0; $i < 3; $i++) {
            self::assertEmpty($value);
            $value = $i;
          }
          self::assertEmpty($flag);
        }
      }

      final class Helper {
        public static function assertEmpty(mixed $actual): void { echo 1; }
      }
      """
    When I run Psalter with the issues "UnspecificEmptyAssertion"
    Then the code is
      """
      trait Asserting {
        public function inTrait(bool $flag): void {
          self::assertEmpty($flag);
        }
      }

      final class MyTestCase extends TestCase {
        use Asserting;

        public function check(MyTestCase|Helper $union, ?MyTestCase $nullable, bool $maybe, bool $suppressed, bool $changing, bool $flag): void {
          $union->assertEmpty($maybe);
          $nullable?->assertEmpty($maybe);
          /** @psalm-suppress UnspecificEmptyAssertion */
          self::assertEmpty($suppressed);
          $value = $changing;
          for ($i = 0; $i < 3; $i++) {
            self::assertEmpty($value);
            $value = $i;
          }
          self::assertFalse($flag);
        }
      }

      final class Helper {
        public static function assertEmpty(mixed $actual): void { echo 1; }
      }
      """

  Scenario: Psalter keeps assertions whose method name is dynamic
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function check(bool $first, bool $second, bool $third, ?int $value): void {
          $empty = 'assertEmpty';
          $this->{$empty}($first);
          $this->$empty($second);
          self::$empty($third);
          $same = 'assertSame';
          $this->{$same}(null, $value);
          $this->$same(null, $value);
        }
      }
      """
    When I run Psalter with the issues "UnspecificEmptyAssertion,UnspecificNullAssertion"
    Then the code is
      """
      final class MyTestCase extends TestCase {
        public function check(bool $first, bool $second, bool $third, ?int $value): void {
          $empty = 'assertEmpty';
          $this->{$empty}($first);
          $this->$empty($second);
          self::$empty($third);
          $same = 'assertSame';
          $this->{$same}(null, $value);
          $this->$same(null, $value);
        }
      }
      """
