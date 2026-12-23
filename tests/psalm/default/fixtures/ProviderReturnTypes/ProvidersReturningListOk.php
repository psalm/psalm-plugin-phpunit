<?php

// Providers returning list are ok

namespace ProviderReturnTypes\ProvidersReturningListOk;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, non-empty-list<int>>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield "dataset name" => [1];
  }
  /**
   * @psalm-capabilities read-props
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $_p): void {}
}
