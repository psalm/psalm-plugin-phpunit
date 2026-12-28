<?php

// Missing param type on a test with tuple data provider does not crash psalm

namespace Regressions\MissingParamTypeTestTupleDataProviderDoesNotCrashPsalm;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  /**
   * @psalm-suppress MissingParamType
   * @psalm-capabilities read-props
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething($data): void {}

  /**
   * @return iterable<string, array{int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return ['case 1' => [1]];
  }
}
