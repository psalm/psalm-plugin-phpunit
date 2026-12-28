<?php

// The provider of an inherited protected test-named method is not checked against the child's provider

namespace DataProviders\ProviderInheritedProtectedTestNamedMethodNotChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class BaseTestCase extends TestCase
{
  /**
   * @return iterable<int, array<int, int>>
   * @psalm-pure
   */
  abstract public function provide();

  #[DataProvider('provide')]
  protected function testHelper(int $int): void {
    $this->assertSame(1, $int);
  }

  public function testUses(): void {
    $this->testHelper(1);
  }
}

final class MyTestCase extends BaseTestCase
{
  /**
   * @return iterable<int, array<int, int>>
   * @psalm-pure
   */
  #[\Override]
  public function provide() {
    yield [1];
  }
}
