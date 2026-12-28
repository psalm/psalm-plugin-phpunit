<?php

// The datasets of a trait implementing a data provider are checked for the inherited test

namespace DataProviders\DatasetsTraitImplementingDataProviderCheckedInherited;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class BaseTestCase extends TestCase {
  /**
   * @return array<array<mixed>>
   * @psalm-pure
   */
  abstract public static function amounts(): array;

  /** @psalm-suppress MixedArgument */
  #[DataProvider('amounts')]
  public function testAmount(int $cents): void {}
}

trait Declared {
  /**
   * @return list<array{string}>
   * @psalm-pure
   */
  // error: InvalidArgument "Argument 1 of DataProviders\DatasetsTraitImplementingDataProviderCheckedInherited\DeclaredTestCase::testAmount expects int, string provided by DataProviders\DatasetsTraitImplementingDataProviderCheckedInherited\Declared::amounts():(list<list{string}>)"
  public static function amounts(): array {
    return [['100']];
  }
}

trait Inferred {
  /** @psalm-pure */
  // error: InvalidArgument "Argument 1 of DataProviders\DatasetsTraitImplementingDataProviderCheckedInherited\InferredTestCase::testAmount expects int, '100' provided by DataProviders\DatasetsTraitImplementingDataProviderCheckedInherited\Inferred::amounts():(array{0: list{'100'}})"
  public static function amounts(): array {
    return [['100']];
  }
}

final class DeclaredTestCase extends BaseTestCase {
  use Declared;
}

final class InferredTestCase extends BaseTestCase {
  use Inferred;
}
