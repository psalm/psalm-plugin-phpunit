<?php

// A provider value that does not fit the parameter type at all stays an invalid argument

namespace Datasets\ProviderValueDoesNotFitParameterTypeAllStaysInvalid;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, list{int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield 'x' => [1];
  }

  // error: InvalidArgument "Argument 1 of Datasets\ProviderValueDoesNotFitParameterTypeAllStaysInvalid\MyTestCase::testSomething expects string, int provided by Datasets\ProviderValueDoesNotFitParameterTypeAllStaysInvalid\MyTestCase::provide():(iterable[pure]<string, list{int}>)"
  #[DataProvider('provide')]
  public function testSomething(string $s): void {
    $this->assertSame('', $s);
  }
}
