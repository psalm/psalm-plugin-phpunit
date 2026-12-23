<?php

// A generator provider without a @return type reports datasets that do not match the test

namespace ProviderReturnTypes\GeneratorProviderWithoutReturnTypeReportsDatasetsDo;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /** @psalm-pure */
  public static function provide(): \Generator {
    yield 'one' => ['x'];
  }

  // error: InvalidArgument "Argument 1 of ProviderReturnTypes\GeneratorProviderWithoutReturnTypeReportsDatasetsDo\MyTestCase::testSomething expects int, 'x' provided by ProviderReturnTypes\GeneratorProviderWithoutReturnTypeReportsDatasetsDo\MyTestCase::provide():(Generator<'one', list{'x'}, mixed, mixed>)"
  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
