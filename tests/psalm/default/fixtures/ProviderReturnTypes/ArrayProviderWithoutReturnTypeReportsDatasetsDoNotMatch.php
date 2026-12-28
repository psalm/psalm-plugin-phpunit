<?php

// An array provider without a @return type reports datasets that do not match the test

namespace ProviderReturnTypes\ArrayProviderWithoutReturnTypeReportsDatasetsDoNotMatch;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /** @psalm-pure */
  public static function provide(): array {
    return ['one' => ['x']];
  }

  // error: InvalidArgument "Argument 1 of ProviderReturnTypes\ArrayProviderWithoutReturnTypeReportsDatasetsDoNotMatch\MyTestCase::testSomething expects int, 'x' provided by ProviderReturnTypes\ArrayProviderWithoutReturnTypeReportsDatasetsDoNotMatch\MyTestCase::provide():(array{one: list{'x'}})"
  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
