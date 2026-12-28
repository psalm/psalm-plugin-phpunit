<?php

// An implementation with a different but still mixed @return type is not reported again

namespace DataProviders\ImplementationDifferentButStillMixedReturnType;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class BaseTestCase extends TestCase {
  /**
   * @return iterable<array<mixed>>
   * @psalm-pure
   */
  abstract public static function amounts(): iterable;

  // error: MixedArgument "Argument 1 of DataProviders\ImplementationDifferentButStillMixedReturnType\BaseTestCase::testAmount cannot be mixed, expecting int provided by DataProviders\ImplementationDifferentButStillMixedReturnType\BaseTestCase::amounts():(iterable<mixed, array<array-key, mixed>>)"
  #[DataProvider('amounts')]
  public function testAmount(int $cents): void {}
}

final class MyTestCase extends BaseTestCase {
  /**
   * @return array<string, array<mixed>>
   * @psalm-pure
   */
  #[\Override]
  public static function amounts(): array {
    return ['one' => [1]];
  }
}
