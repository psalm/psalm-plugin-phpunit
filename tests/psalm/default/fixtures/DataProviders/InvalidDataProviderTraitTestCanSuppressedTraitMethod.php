<?php

// Invalid data provider of a trait test can be suppressed on the trait method

namespace DataProviders\InvalidDataProviderTraitTestCanSuppressedTraitMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-immutable */
trait MyTestTrait {
  /**
   * @return void
   * @psalm-suppress InvalidDataProvider
   * @psalm-capabilities read-props
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $_i) {}
}

final class MyTestCase extends TestCase {
  use MyTestTrait;

  /**
   * @return iterable<int,array{int}>
   * @psalm-pure
   */
  public function provide() { return [[1]]; }
}
