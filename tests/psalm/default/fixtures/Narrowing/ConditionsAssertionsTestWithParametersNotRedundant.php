<?php

// Conditions and assertions on #[TestWith] parameters are not redundant

namespace Narrowing\ConditionsAssertionsTestWithParametersNotRedundant;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestWith;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /** @param array{name?: string} $options */
  #[TestWith(['b', true, 1, [], [1, 2], self::class, self::class, 100, ['name' => 'a'], null])]
  #[TestWith(['a', true, 2, [], [3], self::class, self::class, 100, ['name' => 'b'], null])]
  public function testSomething(?string $nullable, bool $flag, int|string $id, array $empty, array $list, string $same, string $class, int $cents, array $options, mixed $nothing): void {
    $this->assertTrue(true);
    assertType('null|string', $nullable);
    assertType('bool', $flag);
    assertType('int|string', $id);
    assertType('array<array-key, mixed>', $empty);
    assertType('list<int>', $list);
    assertType('class-string', $same);
    assertType('class-string', $class);
    assertType('int', $cents);
    assertType('array{name?: string}', $options);
    assertType('mixed', $nothing);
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
    $this->assertTrue(true);
    assertType('array{a: int, b?: mixed}', $row);
    assertType('list{0?: string, 1?: int, 2?: mixed}', $items);
    if (array_key_exists('b', $row)) {
      return;
    }
  }
}
