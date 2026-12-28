<?php

// A dataset that violates the bound of a test method template is reported

namespace Datasets\DatasetViolatesBoundTestMethodTemplateReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return list<array{string}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [['x']];
  }

  /**
   * @template T of int
   * @param T $value
   */
  // error: InvalidArgument "Argument 1 of Datasets\DatasetViolatesBoundTestMethodTemplateReported\MyTestCase::testSomething expects int, string provided by Datasets\DatasetViolatesBoundTestMethodTemplateReported\MyTestCase::provide():(list<list{string}>)"
  #[DataProvider('provide')]
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}
