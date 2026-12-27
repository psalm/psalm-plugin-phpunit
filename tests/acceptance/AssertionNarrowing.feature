Feature: AssertionNarrowing

  Background:
    Given PHPUnit identifies as version "12.0.0"

  Scenario: assertArrayHasKey defines the offset like array_key_exists
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param array{k?: int, o: int} $shape
         * @param array{k?: ?int} $nullable
         * @param array<string, int> $map
         * @param list<int> $list
         * @param array<array-key, int> $any
         */
        public function testKey(array $shape, array $nullable, array $map, array $list, array $any, int|string $key): void {
          self::assertArrayHasKey('k', $shape);
          self::assertArrayHasKey('k', $nullable);
          self::assertArrayHasKey('k', $map);
          self::assertArrayHasKey('1', $list);
          self::assertArrayHasKey($key, $any);
          /** @psalm-check-type-exact $shape = array{k: int, o: int} */
          /** @psalm-check-type-exact $nullable = array{k: ?int} */
          /** @psalm-check-type-exact $map = array{k: int, ...<string, int>} */
          /** @psalm-check-type-exact $list = list{int, int, ...<int>} */
          /** @psalm-check-type-exact $any = non-empty-array<array-key, int> */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertArrayNotHasKey removes an optional key
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param array{k?: int, o: int} $shape
         */
        public function testKey(array $shape): void {
          self::assertArrayNotHasKey('k', $shape);
          /** @psalm-check-type-exact $shape = array{o: int} */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A key of several literals or a nullable key does not define or remove a certain offset
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param array{x?: int, y?: int, o: int} $without
         * @param array{''?: int, o: int} $nullable
         * @param array<string, int> $values
         * @param array<string, array{k?: int}> $rows
         * @param 'x'|'y' $key
         */
        public function testKey(array $without, array $nullable, array $values, array $rows, string $key, ?string $maybe): void {
          self::assertArrayNotHasKey($key, $without);
          self::assertArrayNotHasKey($maybe, $nullable);
          self::assertGreaterThan(5, $values[$key]);
          self::assertArrayHasKey('k', $rows[$key]);
          /** @psalm-check-type-exact $without = array{x?: int, y?: int, o: int} */
          /** @psalm-check-type-exact $nullable = array{''?: int, o: int} */
          /** @psalm-check-type-exact $values = array<string, int> */
          /** @psalm-check-type-exact $rows = array<string, array{k?: int}> */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertNotSame excludes a single literal, null or enum case
    Given I have the following code
      """
      enum Suit { case Hearts; case Spades; case Clubs; }
      final class MyTestCase extends TestCase {
        /**
         * @param 'a'|'b'|1|null $value
         */
        public function testNotSame(string|int|null $value, ?string $name, Suit $suit, bool $flag, string|false $found): void {
          $null = null;
          $true = true;
          $false = false;
          self::assertNotSame('a', $value);
          self::assertNotSame(1, $value);
          self::assertNotSame($null, $name);
          self::assertNotSame(Suit::Hearts, $suit);
          self::assertNotSame($true, $flag);
          self::assertNotSame($false, $found);
          /** @psalm-check-type-exact $value = 'b'|null */
          /** @psalm-check-type-exact $name = string */
          /** @psalm-check-type-exact $suit = Suit::Spades|Suit::Clubs */
          /** @psalm-check-type-exact $flag = false */
          /** @psalm-check-type-exact $found = string */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertNotSame with several expected values or a float excludes nothing
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param 'a'|'b' $expected
         * @param 'a'|'b' $actual
         * @param 1|2|float $number
         */
        public function testNotSame(string $expected, string $actual, int|float $number): void {
          self::assertNotSame($expected, $actual);
          self::assertNotSame(1.0, $number);
          /** @psalm-check-type-exact $actual = 'a'|'b' */
          /** @psalm-check-type-exact $number = 1|2|float */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertCount and assertNotCount narrow arrays like count
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param list<int> $two
         * @param list<int> $none
         * @param array<string, int> $map
         * @param list<int> $some
         * @param list{0: int, 1?: int} $one
         */
        public function testCount(array $two, array $none, array $map, array $some, array $one): void {
          self::assertCount(2, $two);
          self::assertCount(0, $none);
          self::assertCount(2, $map);
          self::assertNotCount(0, $some);
          self::assertNotCount(2, $one);
          /** @psalm-check-type-exact $two = list{int, int} */
          /** @psalm-check-type-exact $none = array<never, never> */
          /** @psalm-check-type-exact $map = non-empty-array<string, int> */
          /** @psalm-check-type-exact $some = non-empty-list<int> */
          /** @psalm-check-type-exact $one = list{int} */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertEmpty narrows arrays and scalars like empty
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param list<int> $list
         * @param array-key $key
         * @param scalar $scalar
         * @param array{k?: string} $shape
         */
        public function testEmpty(array $list, ?string $blank, int $number, bool $flag, int|string $key, string|int|float|bool $scalar, float|string $float, array $shape): void {
          self::assertEmpty($list);
          self::assertEmpty($blank);
          self::assertEmpty($number);
          self::assertEmpty($flag);
          self::assertEmpty($key);
          self::assertEmpty($scalar);
          self::assertEmpty($float);
          self::assertEmpty($shape);
          /** @psalm-check-type-exact $list = array<never, never> */
          /** @psalm-check-type-exact $blank = ''|'0'|null */
          /** @psalm-check-type-exact $number = 0 */
          /** @psalm-check-type-exact $flag = false */
          /** @psalm-check-type-exact $key = 0|''|'0' */
          /** @psalm-check-type-exact $scalar = empty-scalar */
          /** @psalm-check-type-exact $float = float|string */
          /** @psalm-check-type-exact $shape = array<never, never> */
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                     | Message                                          |
      | UnspecificEmptyAssertion | Use assertCount(0, ...) instead of assertEmpty() |
      | UnspecificEmptyAssertion | Use assertSame(0, ...) instead of assertEmpty()  |
      | UnspecificEmptyAssertion | Use assertFalse() instead of assertEmpty()       |
      | UnspecificEmptyAssertion | Use assertCount(0, ...) instead of assertEmpty() |
    And I see no other errors

  Scenario: assertContains narrows the needle and the haystack
    Given I have the following code
      """
      enum Suit { case Hearts; case Spades; }
      final class MyTestCase extends TestCase {
        /**
         * @param list<'a'|'b'> $allowed
         * @param array<string, int> $map
         */
        public function testContains(string $value, array $allowed, array $map, mixed $suit): void {
          self::assertContains($value, $allowed);
          self::assertContains(1, $map);
          self::assertContains($suit, [Suit::Hearts, null]);
          /** @psalm-check-type-exact $value = 'a'|'b' */
          /** @psalm-check-type-exact $allowed = non-empty-list<'a'|'b'> */
          /** @psalm-check-type-exact $map = non-empty-array<string, int> */
          /** @psalm-check-type-exact $suit = Suit::Hearts|null */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertContainsEquals narrows only the haystack
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param list<'1'|'2'> $list
         */
        public function testContains(int|string $value, array $list): void {
          self::assertContainsEquals($value, $list);
          /** @psalm-check-type-exact $value = int|string */
          /** @psalm-check-type-exact $list = non-empty-list<'1'|'2'> */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A needle that may be an int in place of a float keeps its type
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param list<int|string> $mixed
         * @param list<float> $floats
         * @param list<list<float>> $nested
         * @param list<int>|string $row
         */
        public function testContains(float|string $value, int|string $number, array $mixed, array $floats, array $nested, array|string $row): void {
          self::assertContains($value, $mixed);
          self::assertContains($number, $floats);
          self::assertContains($row, $nested);
          /** @psalm-check-type-exact $value = float|string */
          /** @psalm-check-type-exact $number = int|string */
          /** @psalm-check-type-exact $row = list<int>|string */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: The comparison assertions narrow an int to a range
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testCompare(int $greater, int $atLeast, int $less, int $atMost): void {
          self::assertGreaterThan(0, $greater);
          self::assertGreaterThanOrEqual(0, $atLeast);
          self::assertLessThan(5, $less);
          self::assertLessThanOrEqual(5, $atMost);
          /** @psalm-check-type-exact $greater = int<1, max> */
          /** @psalm-check-type-exact $atLeast = int<0, max> */
          /** @psalm-check-type-exact $less = int<min, 4> */
          /** @psalm-check-type-exact $atMost = int<min, 5> */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: The comparison assertions keep a type that PHP may juggle
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        public function testCompare(int|float $number, ?int $nullable, int|string $either, int $actual, int $limit): void {
          self::assertGreaterThan(0, $number);
          self::assertLessThan(5, $nullable);
          self::assertGreaterThanOrEqual(0, $either);
          self::assertGreaterThan($limit, $actual);
          /** @psalm-check-type-exact $number = int|float */
          /** @psalm-check-type-exact $nullable = int|null */
          /** @psalm-check-type-exact $either = int|string */
          /** @psalm-check-type-exact $actual = int */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Assertions narrow nested offsets and properties
    Given I have the following code
      """
      final class Order {
        /** @var array{k?: int} */
        public array $data = [];
      }
      final class MyTestCase extends TestCase {
        /** @var list<int> */
        private array $items = [];
        /** @var list<int> */
        private static array $shared = [];

        /**
         * @param array{x: array{k?: int}} $nested
         * @param list<array{id: int}> $rows
         */
        public function testNested(array $nested, array $rows, Order $order): void {
          self::assertArrayHasKey('k', $nested['x']);
          self::assertGreaterThan(0, $rows[0]['id']);
          self::assertArrayHasKey('k', $order->data);
          self::assertCount(1, $this->items);
          self::assertCount(1, self::$shared);
          $data = $order->data;
          $items = $this->items;
          $shared = self::$shared;
          /** @psalm-check-type-exact $nested = array{x: array{k: int}} */
          /** @psalm-check-type-exact $rows = list{array{id: int<1, max>}, ...<array{id: int}>} */
          /** @psalm-check-type-exact $data = array{k: int} */
          /** @psalm-check-type-exact $items = list{int} */
          /** @psalm-check-type-exact $shared = list{int} */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: An assertion that null passes does not narrow an offset, which may be missing
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param list<int> $less
         * @param list<int> $atLeast
         * @param list<'a'|'b'> $notSame
         * @param list<string> $contained
         * @param list<string> $empty
         * @param list<array{id: int}> $rows
         * @param array{o: int, ...<string, int>} $open
         * @param array<string, 'a'|'b'> $map
         * @param array<string, string> $texts
         * @param array{k: 'a'|'b'} $required
         */
        public function testMissing(
          array $less,
          array $atLeast,
          array $notSame,
          array $contained,
          array $empty,
          array $rows,
          array $open,
          array $map,
          array $texts,
          array $required,
          string $key,
        ): void {
          self::assertLessThan(5, $less[1]);
          self::assertGreaterThanOrEqual(0, $atLeast[1]);
          self::assertNotSame('a', $notSame[0]);
          self::assertContains($contained[1], ['a', null]);
          self::assertEmpty($empty[1]);
          self::assertLessThanOrEqual(5, $rows[0]['id']);
          self::assertLessThan(5, $open['k']);
          self::assertNotSame('a', $map[$key]);
          self::assertEmpty($texts['maybe']);
          self::assertNotSame('a', $required['k']);
          /** @psalm-check-type-exact $less = list<int> */
          /** @psalm-check-type-exact $atLeast = list<int> */
          /** @psalm-check-type-exact $notSame = list<'a'|'b'> */
          /** @psalm-check-type-exact $contained = list<string> */
          /** @psalm-check-type-exact $empty = list<string> */
          /** @psalm-check-type-exact $rows = list<array{id: int}> */
          /** @psalm-check-type-exact $open = array{o: int, ...<string, int>} */
          /** @psalm-check-type-exact $map = array<string, 'a'|'b'> */
          /** @psalm-check-type-exact $texts = array<string, string> */
          /** @psalm-check-type-exact $required = array{k: 'a'|'b'} */
          if ($map[$key] === 'b') {
            echo 'b';
          }
          if ($texts['maybe'] === '') {
            echo 'empty';
          }
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Assertions on ArrayAccess, Countable and Traversable objects keep their type
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param \ArrayAccess<array-key, mixed> $offsets
         * @param \ArrayAccess<array-key, mixed>|array{k?: int} $keyed
         * @param \ArrayObject<string, int> $object
         * @param \ArrayObject<int, int>|list<int> $counted
         * @param \ArrayObject<int, int>|list<int> $filled
         * @param \Traversable<int, 'a'> $letters
         * @param iterable<int, int> $empty
         */
        public function testObjects(
          \ArrayAccess $offsets,
          \ArrayAccess|array $keyed,
          \ArrayObject $object,
          \ArrayObject|array $counted,
          \ArrayObject|array $filled,
          \Traversable $letters,
          iterable $empty,
          ?\Countable $countable,
          string $letter,
        ): void {
          self::assertArrayHasKey('k', $offsets);
          self::assertCount(2, $object);
          self::assertEmpty($object);
          self::assertArrayHasKey('k', $keyed);
          self::assertCount(2, $counted);
          self::assertContains(1, $filled);
          self::assertContainsEquals(1, $filled);
          self::assertContains($letter, $letters);
          self::assertEmpty($empty);
          self::assertEmpty($countable);
          /** @psalm-check-type-exact $offsets = \ArrayAccess<array-key, mixed> */
          /** @psalm-check-type-exact $object = \ArrayObject<string, int> */
          /** @psalm-check-type-exact $keyed = \ArrayAccess<array-key, mixed>|array{k?: int} */
          /** @psalm-check-type-exact $counted = \ArrayObject<int, int>|list<int> */
          /** @psalm-check-type-exact $filled = \ArrayObject<int, int>|list<int> */
          /** @psalm-check-type-exact $letter = string */
          /** @psalm-check-type-exact $empty = iterable<int, int> */
          /** @psalm-check-type-exact $countable = \Countable|null */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Redundant, impossible and mixed value-dependent assertions are not reported
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param array{k: int} $shape
         * @param int<5, 9> $id
         * @param 'a' $letter
         * @param list<int> $ints
         */
        public function testRedundant(array $shape, int $id, string $letter, array $ints, string $text, mixed $mixed): void {
          self::assertArrayHasKey('k', $shape);
          self::assertArrayHasKey('z', $shape);
          self::assertArrayNotHasKey('k', $shape);
          self::assertCount(1, $shape);
          self::assertCount(3, $shape);
          self::assertEmpty($shape);
          self::assertGreaterThan(0, $id);
          self::assertGreaterThan(20, $id);
          self::assertNotSame('a', $letter);
          self::assertNotSame('b', $letter);
          self::assertContains($text, $ints);
          self::assertEmpty($mixed);
          self::assertNotSame(1, $mixed);
          self::assertLessThan(1, $mixed);
          /** @psalm-check-type-exact $shape = array{k: int} */
          /** @psalm-check-type-exact $id = int<5, 9> */
          /** @psalm-check-type-exact $letter = 'a' */
          /** @psalm-check-type-exact $text = string */
          /** @psalm-check-type-exact $mixed = mixed */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertContains on an array known not to be empty is not reported
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param array{k: int} $shape
         * @param non-empty-list<int> $list
         */
        public function testContains(array $shape, array $list): void {
          self::assertContains(1, $shape);
          self::assertContainsEquals('1', $list);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Asserting on an argument that an earlier assertion narrowed is not reported
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param list<string> $list
         * @param list<int> $counted
         * @param array{k?: int} $shape
         * @param list<int> $empty
         */
        public function testTwice(array $list, array $counted, array $shape, array $empty): void {
          self::assertContains('x', $list);
          self::assertContains('y', $list);
          self::assertContainsEquals('x', $list);
          self::assertNotEmpty($list);
          self::assertCount(2, $counted);
          self::assertCount(2, $counted);
          self::assertNotEmpty($counted);
          self::assertArrayHasKey('k', $shape);
          self::assertArrayHasKey('k', $shape);
          self::assertNotEmpty($shape);
          self::assertEmpty($empty);
          self::assertCount(0, $empty);
          /** @psalm-check-type-exact $list = non-empty-list<string> */
          /** @psalm-check-type-exact $counted = list{int, int} */
          /** @psalm-check-type-exact $shape = array{k: int} */
          /** @psalm-check-type-exact $empty = array<never, never> */
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                     | Message                                          |
      | UnspecificEmptyAssertion | Use assertCount(0, ...) instead of assertEmpty() |
    And I see no other errors

  Scenario: Every spelling of the assertion call narrows
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param list<int> $a
         * @param list<int> $b
         * @param list<int> $c
         * @param list<int> $d
         * @param list<int> $e
         */
        public function testSpellings(array $a, array $b, array $c, array $d, array $e, TestCase $other): void {
          $this->assertCount(1, $a);
          static::assertCount(1, $b);
          parent::assertCount(1, $c);
          \PHPUnit\Framework\Assert::assertCount(1, $d, 'message');
          $other->ASSERTCOUNT(1, $e);
          /** @psalm-check-type-exact $a = list{int} */
          /** @psalm-check-type-exact $b = list{int} */
          /** @psalm-check-type-exact $c = list{int} */
          /** @psalm-check-type-exact $d = list{int} */
          /** @psalm-check-type-exact $e = list{int} */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Unpacked arguments, first class callables and other receivers narrow nothing
    Given I have the following code
      """
      final class Helper {
        /**
         * @param list<int> $haystack
         */
        public function assertCount(int $expected, array $haystack): void {
          if ($expected > \count($haystack)) {
            throw new \RuntimeException('Too few');
          }
        }
      }
      final class MyTestCase extends TestCase {
        /**
         * @param list<int> $a
         * @param list<int> $b
         * @param list<int> $c
         */
        public function testForms(array $a, array $b, array $c, TestCase|Helper $either): void {
          self::assertCount(...[1, $a]);
          $assert = self::assertCount(...);
          $assert(1, $b);
          $either->assertCount(1, $c);
          /** @psalm-check-type-exact $a = list<int> */
          /** @psalm-check-type-exact $b = list<int> */
          /** @psalm-check-type-exact $c = list<int> */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Named arguments narrow nothing
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param list<int> $list
         */
        public function testNamed(array $list): void {
          self::assertCount(1, haystack: $list);
          /** @psalm-check-type-exact $list = list<int> */
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                    | Message                                                               |
      | NamedArgumentNotAllowed | Method NS\MyTestCase::assertCount called with named argument haystack |
    And I see no other errors

  Scenario: An argument is narrowed next to a call in a later argument
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /** @var list<'a'|'b'> */
        private array $letters = [];

        /**
         * @param list<int> $list
         */
        public function testCalls(string $letter, array $list, string $name): void {
          self::assertContains($letter, $this->all());
          self::assertCount(2, $list, \sprintf('%s', $name));
          /** @psalm-check-type-exact $letter = 'a'|'b' */
          /** @psalm-check-type-exact $list = list{int, int} */
        }

        /**
         * @return list<'a'|'b'>
         * @psalm-mutation-free
         */
        private function all(): array {
          return $this->letters;
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Narrowing follows references and ends with the loop that asserts
    Given I have the following code
      """
      final class MyTestCase extends TestCase {
        /**
         * @param list<int> $list
         * @param list<array{k?: int}> $rows
         * @param list<int> $queue
         */
        public function testFlow(array $list, array $rows, array $queue, int $steps): void {
          $alias = &$list;
          self::assertCount(1, $list);
          /** @psalm-check-type-exact $alias = list{int} */
          foreach ($rows as $row) {
            self::assertArrayHasKey('k', $row);
            /** @psalm-check-type-exact $row = array{k: int} */
          }
          /** @psalm-check-type-exact $rows = list<array{k?: int}> */
          for ($i = 0; $i < $steps; $i++) {
            self::assertCount(0, $queue);
            $queue[] = 1;
          }
          /** @psalm-check-type-exact $queue = list<int> */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: An assertion that contradicts an earlier one narrows the declared type of the property
    Given I have the following code
      """
      final class Queue {
        /** @var list<int> */
        public array $jobs = [1];

        public static ?Queue $current = null;

        public static function pushToCurrent(): void {
          if (self::$current !== null) {
            self::$current->jobs[] = 2;
          }
        }
      }

      final class MyTestCase extends TestCase {
        public function testStaleCount(Queue $queue): void {
          $this->assertCount(1, $queue->jobs);
          Queue::pushToCurrent();
          $this->assertCount(2, $queue->jobs);
          $this->assertSame(2, $queue->jobs[1]);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: Every assertion that contradicts the known type of a property narrows its declared type
    Given I have the following code
      """
      final class State {
        /** @var list<int> */
        public array $list = [];
        /** @var array{k?: int, o: int} */
        public array $shape = ['o' => 1];
        /** @var 'a'|'b'|'c' */
        public string $letter = 'a';
        public int $number = 1;

        public static function change(): void {
          echo 'changes the state';
        }
      }

      final class MyTestCase extends TestCase {
        public function testList(State $state): void {
          self::assertCount(1, $state->list);
          State::change();
          self::assertEmpty($state->list);
          $empty = $state->list;
          State::change();
          self::assertNotCount(0, $state->list);
          $notEmpty = $state->list;
          self::assertCount(0, $state->list);
          State::change();
          self::assertContains(1, $state->list);
          $containing = $state->list;
          self::assertCount(1, $state->list);
          State::change();
          self::assertArrayHasKey(1, $state->list);
          $withKey = $state->list;
          /** @psalm-check-type-exact $empty = array<never, never> */
          /** @psalm-check-type-exact $notEmpty = non-empty-list<int> */
          /** @psalm-check-type-exact $containing = non-empty-list<int> */
          /** @psalm-check-type-exact $withKey = list{int, int, ...<int>} */
        }

        public function testShape(State $state): void {
          self::assertArrayHasKey('k', $state->shape);
          State::change();
          self::assertArrayNotHasKey('k', $state->shape);
          $without = $state->shape;
          State::change();
          self::assertArrayHasKey('k', $state->shape);
          $with = $state->shape;
          /** @psalm-check-type-exact $without = array{o: int} */
          /** @psalm-check-type-exact $with = array{k: int, o: int} */
        }

        public function testScalars(State $state): void {
          self::assertLessThan(5, $state->number);
          State::change();
          self::assertGreaterThan(9, $state->number);
          $greater = $state->number;
          State::change();
          self::assertLessThan(3, $state->number);
          $less = $state->number;
          self::assertSame('a', $state->letter);
          State::change();
          self::assertNotSame('a', $state->letter);
          $letter = $state->letter;
          /** @psalm-check-type-exact $greater = int<10, max> */
          /** @psalm-check-type-exact $less = int<min, 2> */
          /** @psalm-check-type-exact $letter = 'b'|'c' */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A contradicting assertion narrows the declared type of every kind of property
    Given I have the following code
      """
      /**
       * @template T
       * @property list<int> $magic
       */
      final class Record {
        /** @var list<T> */
        public array $items = [];
        /** @var array<string, list<int>> */
        public array $rows = [];
        /** @var list<int> */
        public static array $all = [];

        /** @return list<int> */
        public function __get(string $name): array {
          return [\strlen($name)];
        }

        /** @param list<int> $value */
        public function __set(string $name, array $value): void {
          echo $name, \count($value);
        }

        public static function refresh(): void {
          echo 'changes a record';
        }
      }

      final class Other {
        public static function refresh(): void {
          echo 'changes a record';
        }
      }

      final class MyTestCase extends TestCase {
        /**
         * @param Record<string> $record
         * @param list<Record<string>> $records
         */
        public function testProperties(Record $record, array $records): void {
          self::assertCount(1, $record->magic);
          self::assertCount(1, $record->items);
          self::assertCount(1, $record->rows['a']);
          self::assertCount(1, $records[0]->items);
          self::assertCount(1, Record::$all);
          Other::refresh();
          self::assertCount(2, $record->magic);
          self::assertCount(2, $record->items);
          self::assertCount(2, $record->rows['a']);
          self::assertCount(2, $records[0]->items);
          self::assertCount(2, Record::$all);
          echo $record->magic[1], $record->items[1], $record->rows['a'][1], $records[0]->items[1], Record::$all[1];
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: An assertion contradicts a type narrowed by code
    Given I have the following code
      """
      final class Queue {
        /** @var list<int> */
        public array $jobs = [];

        public static function push(): void {
          echo 'pushes to a queue';
        }
      }

      final class MyTestCase extends TestCase {
        public function testCondition(Queue $queue): void {
          if (\count($queue->jobs) === 1) {
            Queue::push();
            self::assertCount(2, $queue->jobs);
            echo $queue->jobs[1];
          }
        }

        public function testAssignment(Queue $queue): void {
          $queue->jobs = [1];
          Queue::push();
          self::assertCount(2, $queue->jobs);
          echo $queue->jobs[1];
        }

        public function testBranch(Queue $queue, bool $push): void {
          self::assertCount(1, $queue->jobs);
          if ($push) {
            Queue::push();
            self::assertCount(2, $queue->jobs);
          }
          $jobs = $queue->jobs;
          /** @psalm-check-type-exact $jobs = list{0: int, 1?: int} */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A contradicting assertion does not bring back null or another type excluded before
    Given I have the following code
      """
      final class State {
        /** @var list<int>|false|null */
        public array|false|null $list = null;
        /** @var array<string, list<int>|null>|null */
        public ?array $rows = null;
        public int|string|null $id = null;
        /** @var 'a'|'b'|null */
        public ?string $letter = null;

        public static function change(): void {
          echo 'changes the state';
        }
      }

      final class MyTestCase extends TestCase {
        public function testExcluded(State $state): void {
          self::assertIsArray($state->list);
          self::assertNotNull($state->rows);
          self::assertArrayHasKey('a', $state->rows);
          self::assertNotNull($state->rows['a']);
          self::assertIsInt($state->id);
          self::assertCount(1, $state->list);
          self::assertCount(1, $state->rows['a']);
          self::assertGreaterThan(5, $state->id);
          self::assertSame('a', $state->letter);
          State::change();
          self::assertCount(2, $state->list);
          self::assertCount(2, $state->rows['a']);
          self::assertLessThan(3, $state->id);
          self::assertNotSame('a', $state->letter);
          echo $state->list[1], $state->rows['a'][1];
          $id = $state->id;
          $letter = $state->letter;
          /** @psalm-check-type-exact $id = int<min, 2> */
          /** @psalm-check-type-exact $letter = 'b' */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: An assertion that contradicts the declared type keeps the known type
    Given I have the following code
      """
      final class Wrong {
        /** @var array{int} */
        public array $one = [1];
        /** @var array{int}|null */
        public ?array $nullable = null;
        /** @var array{int} */
        public static array $static = [1];
      }

      final class MyTestCase extends TestCase {
        /**
         * @param list<int> $list
         */
        public function testDocblock(Wrong $wrong, array $list): void {
          self::assertNotNull($wrong->nullable);
          self::assertCount(1, $list);
          self::assertCount(2, $wrong->one);
          self::assertCount(2, $wrong->nullable);
          self::assertCount(2, Wrong::$static);
          self::assertCount(2, $list);
          echo $wrong->one[0], $wrong->nullable[0], Wrong::$static[0];
          $one = $wrong->one;
          $nullable = $wrong->nullable;
          $static = Wrong::$static;
          /** @psalm-check-type-exact $one = array{int} */
          /** @psalm-check-type-exact $nullable = array{int} */
          /** @psalm-check-type-exact $static = array{int} */
          /** @psalm-check-type-exact $list = list{int} */
        }
      }
      """
    When I run Psalm
    Then I see no errors
