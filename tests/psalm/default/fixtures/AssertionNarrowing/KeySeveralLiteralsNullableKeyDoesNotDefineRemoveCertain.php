<?php

// A key of several literals or a nullable key does not define or remove a certain offset

namespace AssertionNarrowing\KeySeveralLiteralsNullableKeyDoesNotDefineRemoveCertain;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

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
    assertType('array{x?: int, y?: int, o: int}', $without);
    assertType('array{\'\'?: int, o: int}', $nullable);
    assertType('array<string, int>', $values);
    assertType('array<string, array{k?: int}>', $rows);
  }
}
