<?php

// assertSame keeps a property that the method called on its object may set to null

namespace AssertionNarrowing\AssertSameKeepsPropertyMethodCalledObjectMaySetNull;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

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
    assertType('Box|null', $inner);
  }
}
