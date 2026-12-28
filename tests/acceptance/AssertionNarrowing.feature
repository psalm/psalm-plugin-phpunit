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

  Scenario: assertSame with a value that is not null narrows the object of a nullsafe fetch
    Given I have the following code
      """
      final class Box {
        public string $name = '';
        public ?int $size = null;
      }
      final class MyTestCase extends TestCase {
        public function testNullsafe(?Box $box): void {
          $this->assertSame('x', $box?->name);
          $this->assertNull($box->size);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertSame narrows the first object of a nullsafe chain
    Given I have the following code
      """
      final class Box {
        public string $name = '';
        public ?int $size = null;
        public ?Box $inner = null;
        /** @var list<string> */
        public array $tags = [];

        /** @psalm-mutation-free */
        public function name(): string {
          return $this->name;
        }
      }
      final class MyTestCase extends TestCase {
        /**
         * @param array{k: ?Box} $boxes
         */
        public function testChains(?Box $call, ?Box $twice, ?Box $once, Box $property, array $boxes): void {
          $this->assertSame('x', $call?->name());
          $this->assertSame(1, $twice?->inner?->size);
          $this->assertSame('x', $once?->tags[0]);
          $this->assertSame('x', $property->inner?->name);
          $propertyInner = $property->inner;
          $this->assertSame('x', $boxes['k']?->name);
          /** @psalm-check-type-exact $call = Box */
          /** @psalm-check-type-exact $twice = Box */
          /** @psalm-check-type-exact $once = Box */
          /** @psalm-check-type-exact $propertyInner = Box */
          /** @psalm-check-type-exact $boxes = array{k: Box} */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertSame with a value that may be null keeps the object of a nullsafe fetch
    Given I have the following code
      """
      final class Box {
        public string $name = '';
        public ?int $size = null;
      }
      final class MyTestCase extends TestCase {
        /**
         * @template T
         * @template TShape of array<string, mixed>
         * @template TKey of key-of<TShape>
         * @param T $template
         * @param TShape[TKey] $item
         * @param ?string $docblock
         */
        public function testNullable(
          mixed $mixed,
          ?string $nullable,
          $template,
          $item,
          $docblock,
          ?Box $a,
          ?Box $b,
          ?Box $c,
          ?Box $d,
          ?Box $e,
          ?Box $f,
        ): void {
          $this->assertSame($mixed, $a?->name);
          $this->assertSame($nullable, $b?->name);
          $this->assertSame($template, $c?->name);
          $this->assertSame($item, $d?->name);
          $this->assertSame($docblock, $e?->name);
          $this->assertSame(null, $f?->name);
          /** @psalm-check-type-exact $a = Box|null */
          /** @psalm-check-type-exact $b = Box|null */
          /** @psalm-check-type-exact $c = Box|null */
          /** @psalm-check-type-exact $d = Box|null */
          /** @psalm-check-type-exact $e = Box|null */
          /** @psalm-check-type-exact $f = Box|null */
        }
      }
      """
    When I run Psalm
    Then I see these errors
      | Type                    | Message                                           |
      | UnspecificNullAssertion | Use assertNull() instead of assertSame(null, ...) |
    And I see no other errors

  Scenario: assertSame keeps a property that the method called on its object may set to null
    Given I have the following code
      """
      final class Box {
        public ?Box $inner = null;

        /** @psalm-external-mutation-free */
        public function close(): string {
          $this->inner = null;
          return '';
        }
      }
      final class MyTestCase extends TestCase {
        public function testClose(Box $box): void {
          $this->assertSame('', $box->inner?->close());
          $inner = $box->inner;
          /** @psalm-check-type-exact $inner = Box|null */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertSame on a nullsafe fetch still narrows the actual value
    Given I have the following code
      """
      final class Box {
        public string $name = '';
        public ?int $size = null;
      }
      final class MyTestCase extends TestCase {
        /**
         * @param array{name: string} $row
         */
        public function testActual(string $name, array $row, ?Box $box): void {
          $this->assertSame('x', $name);
          $this->assertSame('y', $row['name']);
          $this->assertSame('x', $box?->name);
          $this->assertSame('z', $box->name);
          $boxName = $box->name;
          /** @psalm-check-type-exact $name = 'x' */
          /** @psalm-check-type-exact $row = array{name: 'y'} */
          /** @psalm-check-type-exact $boxName = 'z' */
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

  Scenario: An assertion that an array is empty is outdated once another one finds an item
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
        public function testPush(Queue $queue): void {
          self::assertCount(0, $queue->jobs);
          Queue::push();
          self::assertCount(1, $queue->jobs);
          echo $queue->jobs[0];
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A contradicting assertion narrows the type of a magic property
    Given I have the following code
      """
      /** @property list<int> $jobs */
      final class Queue {
        /** @return list<int> */
        public function __get(string $name): array {
          return [\strlen($name)];
        }

        /** @param list<int> $value */
        public function __set(string $name, array $value): void {
          echo $name, \count($value);
        }

        public static function push(): void {
          echo 'pushes to a queue';
        }
      }

      final class MyTestCase extends TestCase {
        public function testPush(Queue $queue): void {
          self::assertCount(1, $queue->jobs);
          Queue::push();
          self::assertCount(2, $queue->jobs);
          echo $queue->jobs[1];
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A contradicting assertion narrows the type a generic object or a subclass gives a property
    Given I have the following code
      """
      /** @template T */
      class Node {
        /** @var list<T> */
        public array $values = [];
        /** @var list<static> */
        public array $children = [];

        public static function change(): void {
          echo 'changes a node';
        }
      }

      /** @extends Node<string> */
      final class Leaf extends Node {
        public string $name = '';
      }

      final class MyTestCase extends TestCase {
        public function testChange(Leaf $leaf): void {
          self::assertCount(1, $leaf->values);
          self::assertCount(1, $leaf->children);
          Node::change();
          self::assertCount(2, $leaf->values);
          self::assertCount(2, $leaf->children);
          echo $leaf->values[1], $leaf->children[1]->name;
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A contradicting assertion does not bring back a type excluded before
    Given I have the following code
      """
      final class Queue {
        /** @var list<int>|false|null */
        public array|false|null $jobs = null;
        /** @var array<string, list<int>|null> */
        public array $byName = [];
        public int|string $id = 1;

        public static function push(): void {
          echo 'pushes to a queue';
        }
      }

      final class MyTestCase extends TestCase {
        public function testPush(Queue $queue): void {
          self::assertIsArray($queue->jobs);
          self::assertCount(1, $queue->jobs);
          Queue::push();
          self::assertCount(2, $queue->jobs);
          echo $queue->jobs[1];
        }

        public function testItem(Queue $queue): void {
          self::assertArrayHasKey('a', $queue->byName);
          self::assertNotNull($queue->byName['a']);
          self::assertCount(1, $queue->byName['a']);
          Queue::push();
          self::assertCount(2, $queue->byName['a']);
          echo $queue->byName['a'][0];
        }

        public function testUnion(Queue $queue): void {
          self::assertIsInt($queue->id);
          self::assertGreaterThan(5, $queue->id);
          Queue::push();
          self::assertLessThan(3, $queue->id);
          echo \abs($queue->id);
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
      }

      final class MyTestCase extends TestCase {
        public function testDocblock(Wrong $wrong): void {
          self::assertNotNull($wrong->nullable);
          self::assertCount(2, $wrong->one);
          self::assertCount(2, $wrong->nullable);
          echo $wrong->one[0], $wrong->nullable[0];
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A contradicting assertion keeps a property without a declared type an array
    Given I have the following code
      """
      final class App {
        public function __construct(private readonly \stdClass $state) {}

        public function run(): void {
          $this->state->keys = ['a', 'b'];
          $this->state->errors = [];
        }
      }

      final class MyTestCase extends TestCase {
        public function testRun(): void {
          $state = new \stdClass();
          $app = new App($state);
          $state->keys = [];
          $state->errors = ['a'];
          $app->run();
          self::assertContains('a', $state->keys);
          self::assertContains('b', $state->keys);
          self::assertSame('b', $state->keys[1]);
          self::assertEmpty($state->errors);
          self::assertCount(0, $state->errors);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A contradicting assertion narrows mixed, an iterable and a union to an array
    Given I have the following code
      """
      final class Queue {
        public mixed $mixed = null;
        /** @var iterable<string> */
        public iterable $names = [];
        /** @var array<string, int>|string */
        public array|string $union = '';
        public static mixed $shared = null;

        public static function push(): void {
          echo 'pushes to a queue';
        }
      }

      final class MyTestCase extends TestCase {
        public function testPush(Queue $queue): void {
          $queue->mixed = [];
          $queue->names = ['a'];
          $queue->union = ['a' => 1];
          Queue::$shared = ['a'];
          Queue::push();
          self::assertCount(1, $queue->mixed);
          self::assertCount(2, $queue->names);
          self::assertArrayHasKey('b', $queue->union);
          self::assertCount(0, Queue::$shared);
          $mixed = $queue->mixed;
          $names = $queue->names;
          $union = $queue->union;
          $shared = Queue::$shared;
          /** @psalm-check-type-exact $mixed = non-empty-array<array-key, mixed> */
          /** @psalm-check-type-exact $names = non-empty-array<array-key, string> */
          /** @psalm-check-type-exact $union = array{b: int, ...<string, int>} */
          /** @psalm-check-type-exact $shared = array<never, never> */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A contradicting assertion does not keep the outdated int of a property without a declared type
    Given I have the following code
      """
      final class App {
        public function __construct(private readonly \stdClass $state) {}

        public function run(): void {
          $this->state->count = 7;
        }
      }

      final class MyTestCase extends TestCase {
        public function testRun(): void {
          $state = new \stdClass();
          $app = new App($state);
          $state->count = 0;
          $app->run();
          self::assertGreaterThan(5, $state->count);
          self::assertSame(7, $state->count);
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A property set by a closure or a method of the test is not outdated
    Given I have the following code
      """
      final class Bus {
        /** @param \Closure(string): void $handler */
        public static function dispatch(\Closure $handler): void {
          $handler('x');
        }
      }

      final class MyTestCase extends TestCase {
        public function testClosure(): void {
          $o = new \stdClass();
          $o->result = null;
          Bus::dispatch(static function (string $value) use ($o): void {
            $o->result = $value;
          });
          self::assertSame('x', $o->result);
          self::show($o->result);
        }

        public function testMethod(): void {
          $o = new \stdClass();
          $o->result = null;
          self::fill($o);
          self::assertSame('x', $o->result);
          self::show($o->result);
        }

        private static function fill(\stdClass $o): void {
          $o->result = 'x';
        }

        private static function show(string $value): void {
          echo $value;
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A contradicting assertContains does not narrow the needle to the outdated items
    Given I have the following code
      """
      final class Queue {
        public string $last = '';
        /** @var list<string> */
        public array $names = [];
        /** @var array<string, list<string>> */
        public array $byUser = [];
        /** @var array<string, int> */
        public array $sizes = [];
      }

      final class Worker {
        public function __construct(private readonly Queue $queue) {}

        public function run(): void {
          $this->queue->names = ['a', 'b'];
          $this->queue->byUser = ['x' => ['a', 'b']];
          $this->queue->sizes = ['a' => 1, 'b' => 2];
        }
      }

      final class MyTestCase extends TestCase {
        public function testProperty(Queue $queue): void {
          $worker = new Worker($queue);
          $queue->last = 'b';
          $queue->names = ['a'];
          $worker->run();
          self::assertContains($queue->last, $queue->names);
          self::show($queue->last);
          echo $queue->names[1];
        }

        public function testOffset(Queue $queue): void {
          $worker = new Worker($queue);
          $queue->last = 'b';
          $queue->byUser = ['x' => ['a']];
          $worker->run();
          self::assertContains($queue->last, $queue->byUser['x']);
          self::show($queue->last);
        }

        public function testComputed(Queue $queue): void {
          $worker = new Worker($queue);
          $queue->last = 'b';
          $queue->sizes = ['a' => 1];
          $worker->run();
          self::assertContains($queue->last, \array_keys($queue->sizes));
          self::show($queue->last);
        }

        /** @param 'b' $name */
        private static function show(string $name): void {
          echo $name;
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: assertContains narrows a needle property, also one that a call may have changed
    Given I have the following code
      """
      final class Order {
        public string $status = '';
        /** @var list<'new'|'paid'> */
        public array $log = [];
      }

      final class Cashier {
        public function __construct(private readonly Order $order) {}

        public function pay(): void {
          $this->order->status = 'paid';
        }
      }

      final class MyTestCase extends TestCase {
        /** @param list<'paid'|'done'> $allowed */
        public function testPay(Order $order, array $allowed): void {
          $cashier = new Cashier($order);
          $order->status = 'new';
          $cashier->pay();
          self::assertContains($order->status, ['paid', 'done']);
          $literal = $order->status;
          $order->status = 'new';
          $cashier->pay();
          self::assertContains($order->status, $allowed);
          $variable = $order->status;
          /** @psalm-check-type-exact $literal = 'paid'|'done' */
          /** @psalm-check-type-exact $variable = 'paid'|'done' */
        }

        public function testLog(Order $order): void {
          self::assertContains($order->status, $order->log);
          $status = $order->status;
          $log = $order->log;
          /** @psalm-check-type-exact $status = 'new'|'paid' */
          /** @psalm-check-type-exact $log = non-empty-list<'new'|'paid'> */
        }
      }
      """
    When I run Psalm
    Then I see no errors

  Scenario: A contradicting assertion does not detach a property from its references
    Given I have the following code
      """
      final class State {
        /** @var list<string> */
        public array $names = [];
      }

      final class App {
        public function __construct(private readonly State $state) {}

        public function run(): void {
          $this->state->names = ['a'];
        }
      }

      final class MyTestCase extends TestCase {
        public function testReferenceToProperty(): void {
          $state = new State();
          $app = new App($state);
          $state->names = [];
          $names = &$state->names;
          $app->run();
          self::assertCount(1, $state->names);
          $names = [];
          self::assertSame([], $state->names);
        }

        public function testPropertyIsReference(): void {
          $state = new State();
          $app = new App($state);
          $names = [];
          $state->names = &$names;
          $app->run();
          self::assertCount(1, $state->names);
          $names = [];
          self::assertSame([], $state->names);
        }
      }
      """
    When I run Psalm
    Then I see no errors
