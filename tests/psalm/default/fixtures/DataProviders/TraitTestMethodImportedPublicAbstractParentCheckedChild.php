<?php

// A trait test method imported as public by an abstract parent is checked in a child

namespace DataProviders\TraitTestMethodImportedPublicAbstractParentCheckedChild;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

trait HelperTrait
{
  // error: InvalidDataProvider "Data provider method DataProviders\TraitTestMethodImportedPublicAbstractParentCheckedChild\MyTestCase::provide must be static"
  #[DataProvider('provide')]
  protected function testHelper(int $int): void {
    $this->assertSame(1, $int);
  }
}

abstract class BaseTestCase extends TestCase
{
  use HelperTrait {
    testHelper as public;
  }

  /**
   * @return iterable<int, array<int, int>>
   * @psalm-pure
   */
  abstract public function provide();
}

final class MyTestCase extends BaseTestCase
{
  /**
   * @return iterable<int, array<int, int>>
   * @psalm-pure
   */
  #[\Override]
  public function provide() {
    yield [1];
  }
}
