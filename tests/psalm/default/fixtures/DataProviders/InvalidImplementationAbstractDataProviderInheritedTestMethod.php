<?php

// Invalid implementation of an abstract data provider of an inherited #[Test] method is reported when only the file of the subclass is analysed

namespace DataProviders\InvalidImplementationAbstractDataProviderInheritedTestMethod;

final class MyTestCase extends BaseTestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  #[\Override]
  // error: InvalidDataProvider "Data provider method DataProviders\InvalidImplementationAbstractDataProviderInheritedTestMethod\MyTestCase::provide must be static"
  public function provide() {
    yield [1];
  }
}
