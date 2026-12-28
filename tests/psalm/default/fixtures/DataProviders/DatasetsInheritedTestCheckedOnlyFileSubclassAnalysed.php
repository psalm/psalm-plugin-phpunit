<?php

// Datasets of an inherited test are checked when only the file of the subclass is analysed

namespace DataProviders\DatasetsInheritedTestCheckedOnlyFileSubclassAnalysed;

final class MyTestCase extends BaseTestCase {
  /**
   * @return list<array{string}>
   * @psalm-pure
   */
  #[\Override]
  // error: InvalidArgument "Argument 1 of DataProviders\DatasetsInheritedTestCheckedOnlyFileSubclassAnalysed\MyTestCase::testAmount expects int, string provided by DataProviders\DatasetsInheritedTestCheckedOnlyFileSubclassAnalysed\MyTestCase::amounts():(list<list{string}>)"
  public static function amounts(): array {
    return [['100']];
  }
}
