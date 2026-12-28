<?php

// MissingThrowsDocblock is not reported after expectException

namespace ExpectException\MissingThrowsDocblockNotReportedAfterExpectException;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testThrows(): void {
    $this->expectException(\InvalidArgumentException::class);
    throw new \InvalidArgumentException('boom');
  }

  public function testStaticExpectation(): void {
    self::expectException(\InvalidArgumentException::class);
    throw new \InvalidArgumentException('boom');
  }

  public function testDocumentedCalls(): void {
    $this->expectException(\InvalidArgumentException::class);
    self::fail2();
    $this->fail3();
  }

  public function testDocumentedCallsWithoutExpectation(): void {
    // error: MissingThrowsDocblock "InvalidArgumentException is thrown but not caught - please either catch or add a @throws annotation"
    self::fail2();
    // error: MissingThrowsDocblock "InvalidArgumentException is thrown but not caught - please either catch or add a @throws annotation"
    $this->fail3();
  }

  public function testExpectationOnOtherInstance(): void {
    $other = new self('other');
    $other->expectException(\DomainException::class);
    // error: MissingThrowsDocblock "DomainException is thrown but not caught - please either catch or add a @throws annotation"
    throw new \DomainException('boom');
  }

  public function testWithoutExpectation(): void {
    // error: MissingThrowsDocblock "RuntimeException is thrown but not caught - please either catch or add a @throws annotation"
    throw new \RuntimeException('boom');
  }

  /** @throws \InvalidArgumentException */
  private static function fail2(): void { throw new \InvalidArgumentException('boom'); }

  /** @throws \InvalidArgumentException */
  private function fail3(): void { throw new \InvalidArgumentException('boom'); }
}
