<?php

// Conflicting dataset values for one method template are reported

namespace Datasets\ConflictingDatasetValuesOneMethodTemplateReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @template T
 * @psalm-immutable
 */
final class Box {
  /** @param T $value */
  public function __construct(public mixed $value) {}
}

final class MyTestCase extends TestCase {
  /**
   * @return list<array{Box<int>, Box<string>}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[new Box(1), new Box('a')]];
  }

  /**
   * @template T
   * @param Box<T> $a
   * @param Box<T> $b
   */
  // error: InvalidArgument "Argument 1 of Datasets\ConflictingDatasetValuesOneMethodTemplateReported\MyTestCase::testSomething expects Datasets\ConflictingDatasetValuesOneMethodTemplateReported\Box<int|string>, Datasets\ConflictingDatasetValuesOneMethodTemplateReported\Box<int> provided by Datasets\ConflictingDatasetValuesOneMethodTemplateReported\MyTestCase::provide():(list<list{Datasets\ConflictingDatasetValuesOneMethodTemplateReported\Box<int>, Datasets\ConflictingDatasetValuesOneMethodTemplateReported\Box<string>}>)"
  // error: InvalidArgument "Argument 2 of Datasets\ConflictingDatasetValuesOneMethodTemplateReported\MyTestCase::testSomething expects Datasets\ConflictingDatasetValuesOneMethodTemplateReported\Box<int|string>, Datasets\ConflictingDatasetValuesOneMethodTemplateReported\Box<string> provided by Datasets\ConflictingDatasetValuesOneMethodTemplateReported\MyTestCase::provide():(list<list{Datasets\ConflictingDatasetValuesOneMethodTemplateReported\Box<int>, Datasets\ConflictingDatasetValuesOneMethodTemplateReported\Box<string>}>)"
  #[DataProvider('provide')]
  public function testSomething(Box $a, Box $b): void {
    $this->assertNotSame($a, $b);
  }
}
