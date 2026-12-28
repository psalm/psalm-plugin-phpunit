<?php

// Unused calls before expectException and in other tests are still reported

namespace ExpectException\UnusedCallsBeforeExpectExceptionOtherTestsStillReported;

use PHPUnit\Framework\TestCase;

/** @psalm-immutable */
final class Value {
  /** @psalm-pure */
  public function get(): int { return 1; }
}

/** @psalm-immutable */
final class Other {
  /** @psalm-pure */
  public function get(): int { return 1; }
}

final class MyTestCase extends TestCase {
  public function testBefore(): void {
    // error: UnusedFunctionCall "The call to json_decode seems to have no effect, its result is not used"
    json_decode('', flags: JSON_THROW_ON_ERROR);
    // error: UnusedMethodCall "The call to ExpectException\UnusedCallsBeforeExpectExceptionOtherTestsStillReported\Value::get seems to have no effect, its result is not used"
    (new Value())->get();
    $this->expectException(\JsonException::class);
  }

  /** @psalm-capabilities read-props */
  public function testWithoutExpectation(): void {
    // error: UnusedFunctionCall "The call to json_encode seems to have no effect, its result is not used"
    json_encode(1);
    // error: UnusedMethodCall "The call to ExpectException\UnusedCallsBeforeExpectExceptionOtherTestsStillReported\Other::get seems to have no effect, its result is not used"
    (new Other())->get();
  }

  public function testReturnValueIsUsed(): void {
    $this->assertSame(1, (new Value())->get() + (new Other())->get());
  }
}
