<?php

// assertSame narrows the first object of a nullsafe chain

namespace AssertionNarrowing\AssertSameNarrowsFirstObjectNullsafeChain;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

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
    assertType('Box', $call);
    assertType('Box', $twice);
    assertType('Box', $once);
    assertType('Box', $propertyInner);
    assertType('array{k: Box}', $boxes);
  }
}
