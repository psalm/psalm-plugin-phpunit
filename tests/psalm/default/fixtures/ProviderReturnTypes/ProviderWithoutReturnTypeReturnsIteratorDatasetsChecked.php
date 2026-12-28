<?php

// A provider without a @return type that returns an iterator has its datasets checked

namespace ProviderReturnTypes\ProviderWithoutReturnTypeReturnsIteratorDatasetsChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /** @psalm-pure */
  public static function provide(): iterable {
    return new \ArrayIterator(['one' => ['x']]);
  }

  // error: InvalidArgument "Argument 1 of ProviderReturnTypes\ProviderWithoutReturnTypeReturnsIteratorDatasetsChecked\MyTestCase::testSomething expects int, 'x' provided by ProviderReturnTypes\ProviderWithoutReturnTypeReturnsIteratorDatasetsChecked\MyTestCase::provide():(ArrayIterator[pure]<'one', list{'x'}>)"
  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
