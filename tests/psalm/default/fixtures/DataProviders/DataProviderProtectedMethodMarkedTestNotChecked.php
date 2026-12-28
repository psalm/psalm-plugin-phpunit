<?php

// The data provider of a protected method marked with #[Test] is not checked

namespace DataProviders\DataProviderProtectedMethodMarkedTestNotChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class MyTestCase extends TestCase
{
  #[Test]
  #[DataProvider('missing')]
  protected function helper(string $s): void {
    $this->assertSame('a', $s);
  }

  public function testUses(): void {
    $this->helper('a');
  }
}
