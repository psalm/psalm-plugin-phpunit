<?php

// The templates of a generic test case are replaced in an inherited test

namespace DataProviders\TemplatesGenericTestCaseReplacedInheritedTest;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** @template T */
abstract class BaseTestCase extends TestCase {
  /**
   * @return list<array{T}>
   * @psalm-pure
   */
  abstract public static function amounts(): array;

  /** @param T $cents */
  #[DataProvider('amounts')]
  public function testAmount($cents): void {}
}

/** @extends BaseTestCase<int> */
final class MyTestCase extends BaseTestCase {
  /**
   * @return list<array{int}>
   * @psalm-pure
   */
  #[\Override]
  public static function amounts(): array {
    return [[100]];
  }
}
