<?php

// assertSame with a value that may be null keeps the object of a nullsafe fetch

namespace AssertionNarrowing\AssertSameValueMayNullKeepsObjectNullsafeFetch;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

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
    // error: UnspecificNullAssertion "Use assertNull() instead of assertSame(null, ...)"
    $this->assertSame(null, $f?->name);
    assertType('Box|null', $a);
    assertType('Box|null', $b);
    assertType('Box|null', $c);
    assertType('Box|null', $d);
    assertType('Box|null', $e);
    assertType('Box|null', $f);
  }
}
