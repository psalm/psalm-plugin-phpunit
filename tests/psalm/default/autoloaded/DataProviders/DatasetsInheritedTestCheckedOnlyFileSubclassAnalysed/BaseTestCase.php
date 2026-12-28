<?php

namespace DataProviders\DatasetsInheritedTestCheckedOnlyFileSubclassAnalysed;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  /**
   * @return array<array<mixed>>
   * @psalm-pure
   */
  abstract public static function amounts(): array;

  #[DataProvider('amounts')]
  public function testAmount(int $cents): void {}
}
