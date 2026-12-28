<?php

// A dataset that violates a self bound of a test method template is reported against the class

namespace Datasets\DatasetViolatesSelfBoundTestMethodTemplateReported;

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
   * @template T of self
   * @param T $value
   */
  // error: InvalidArgument "Argument 1 of Datasets\DatasetViolatesSelfBoundTestMethodTemplateReported\MyTestCase::testSomething expects Datasets\DatasetViolatesSelfBoundTestMethodTemplateReported\MyTestCase, string provided by Datasets\DatasetViolatesSelfBoundTestMethodTemplateReported\MyTestCase::provide():(list<list{string}>)"
  #[DataProvider('provide')]
  public function testSomething(object $value): void {
    $this->assertNotNull($value);
  }
}
