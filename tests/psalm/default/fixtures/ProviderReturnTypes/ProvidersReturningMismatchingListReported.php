<?php

// Providers returning mismatching list are reported

namespace ProviderReturnTypes\ProvidersReturningMismatchingListReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, non-empty-list<string>>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield "dataset name" => ["1"];
  }
  /**
   * @psalm-capabilities read-props
   */
  // error: InvalidArgument "Argument 1 of ProviderReturnTypes\ProvidersReturningMismatchingListReported\MyTestCase::testSomething expects int, string provided by ProviderReturnTypes\ProvidersReturningMismatchingListReported\MyTestCase::provide():(iterable[pure]<string, non-empty-list<string>>)"
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $_p): void {}
}
