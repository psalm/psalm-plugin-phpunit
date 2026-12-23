<?php

// A provider without a @return type reports datasets that share a problem once

namespace ProviderReturnTypes\ProviderWithoutReturnTypeReportsDatasetsShareProblem;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /** @psalm-pure */
  public static function provide(): iterable {
    yield 'one' => ['x'];
    yield 'one' => ['x'];
  }

  // error: InvalidArgument "Argument 1 of ProviderReturnTypes\ProviderWithoutReturnTypeReportsDatasetsShareProblem\MyTestCase::testSomething expects int, 'x' provided by ProviderReturnTypes\ProviderWithoutReturnTypeReportsDatasetsShareProblem\MyTestCase::provide():(Generator<'one', list{'x'}, mixed, mixed>)"
  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
