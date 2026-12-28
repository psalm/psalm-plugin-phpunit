<?php

// An iterable provider without a key type reports datasets that do not match the test

namespace ProviderReturnTypes\IterableProviderWithoutKeyTypeReportsDatasetsDoNotMatch;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /**
   * @return iterable<array{int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield [1];
  }

  // error: InvalidArgument "Argument 1 of ProviderReturnTypes\IterableProviderWithoutKeyTypeReportsDatasetsDoNotMatch\MyTestCase::testSomething expects string, int provided by ProviderReturnTypes\IterableProviderWithoutKeyTypeReportsDatasetsDoNotMatch\MyTestCase::provide():(iterable[pure]<mixed, list{int}>)"
  #[DataProvider('provide')]
  public function testSomething(string $s): void {
    $this->assertSame('', $s);
  }
}
