<?php

// Assertions on ArrayAccess, Countable and Traversable objects keep their type

namespace AssertionNarrowing\AssertionsArrayAccessCountableTraversableObjectsKeep;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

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
    assertType('\\ArrayAccess<array-key, mixed>', $offsets);
    assertType('\\ArrayObject<string, int>', $object);
    assertType('\\ArrayAccess<array-key, mixed>|array{k?: int}', $keyed);
    assertType('\\ArrayObject<int, int>|list<int>', $counted);
    assertType('\\ArrayObject<int, int>|list<int>', $filled);
    assertType('string', $letter);
    assertType('iterable<int, int>', $empty);
    assertType('\\Countable|null', $countable);
  }
}
