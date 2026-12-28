<?php

// Unused calls after expectException are not reported

namespace ExpectException\UnusedCallsAfterExpectExceptionNotReported;

use PHPUnit\Framework\TestCase;

/** @psalm-immutable */
final class Value {
  /** @psalm-pure */
  public function get(): int { return 1; }
}

final class MyTestCase extends TestCase {
  public function testAfter(): void {
    $this->expectException(\JsonException::class);
    json_decode('', flags: JSON_THROW_ON_ERROR);
    (new Value())->get();
  }

  public function testAfterStaticCall(): void {
    self::expectExceptionMessage('Syntax error');
    json_decode('', flags: JSON_THROW_ON_ERROR);
  }

  public function testReturnValueIsUsed(): void {
    $this->assertSame(1, (new Value())->get());
  }
}
