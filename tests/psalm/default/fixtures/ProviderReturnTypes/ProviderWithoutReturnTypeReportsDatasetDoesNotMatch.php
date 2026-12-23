<?php

// A provider without a @return type reports the dataset that does not match among the others

namespace ProviderReturnTypes\ProviderWithoutReturnTypeReportsDatasetDoesNotMatch;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /** @psalm-pure */
  public static function provide(): array {
    return [
      'first' => [1],
      'second' => [-6],
      'third' => [0],
      'fourth' => [-6],
    ];
  }

  /** @param int<0, max> $i */
  // error: InvalidArgument "Argument 1 of ProviderReturnTypes\ProviderWithoutReturnTypeReportsDatasetDoesNotMatch\MyTestCase::testSomething expects int<0, max>, -6 provided by ProviderReturnTypes\ProviderWithoutReturnTypeReportsDatasetDoesNotMatch\MyTestCase::provide():(array{fourth: list{-6}})"
  // error: InvalidArgument "Argument 1 of ProviderReturnTypes\ProviderWithoutReturnTypeReportsDatasetDoesNotMatch\MyTestCase::testSomething expects int<0, max>, -6 provided by ProviderReturnTypes\ProviderWithoutReturnTypeReportsDatasetDoesNotMatch\MyTestCase::provide():(array{second: list{-6}})"
  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
