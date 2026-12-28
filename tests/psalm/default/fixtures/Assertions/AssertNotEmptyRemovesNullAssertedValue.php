<?php

// assertNotEmpty removes null from the asserted value

namespace Assertions\AssertNotEmptyRemovesNullAssertedValue;

use PHPUnit\Framework\TestCase;

/** @psalm-immutable */
final class Customer {
  public string $name = 'Ada';
}

final class MyTestCase extends TestCase {
  /** @psalm-pure */
  private function find(): ?Customer { return null; }

  public function testFinds(): void {
    $customer = $this->find();
    // error: UnspecificEmptyAssertion "Use assertNotNull() instead of assertNotEmpty()"
    $this->assertNotEmpty($customer);
    $this->assertSame('Ada', $customer->name);
  }
}
