<?php

// Test parameters are narrowed to the types of their #[TestWith] dataset

namespace Narrowing\TestParametersNarrowedTypesTheirTestWithDataset;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestWith;

use function Psalm\Testing\assertType;

enum Suit: string { case Hearts = 'h'; }

final class MyTestCase extends TestCase {
  private const CENTS = 100;

  #[TestWith([['cents' => 100]])]
  public function testPrice(array $row): void {
    echo number_format($row['cents']);
    assertType('array{cents: int}', $row);
  }

  #[TestWith([1, 1.5, 'a', true, Suit::Hearts, self::CENTS, self::class, ['a' => ['b' => false]], [[1, 'a'], [2, 'b']], [['cents' => 100], ['label' => 'EUR']]])]
  public function testExact(mixed $int, mixed $float, mixed $string, mixed $bool, mixed $suit, mixed $cents, mixed $class, array $nested, array $pairs, array $shapes): void {
    $this->assertTrue(true);
    assertType('int', $int);
    assertType('float', $float);
    assertType('string', $string);
    assertType('bool', $bool);
    assertType('Suit', $suit);
    assertType('int', $cents);
    assertType('class-string', $class);
    assertType('array{a: array{b: bool}}', $nested);
    assertType('list<list{int, string}>', $pairs);
    assertType('list{array{cents: int}, array{label: string}}', $shapes);
  }

  #[TestWith([[5 => 'a', 7 => 'b'], 5, 'a'])]
  public function testLookup(array $names, int $id, string $expected): void {
    $this->assertSame($expected, $names[$id]);
    assertType('array<int, string>', $names);
  }
}
