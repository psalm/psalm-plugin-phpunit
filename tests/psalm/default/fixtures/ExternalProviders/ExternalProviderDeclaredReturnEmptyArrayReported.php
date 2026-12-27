<?php

// An external provider declared to return an empty array is reported

namespace ExternalProviders\ExternalProviderDeclaredReturnEmptyArrayReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderExternal;

final class Datasets {
  /**
   * @return array{}
   * @psalm-pure
   */
  public static function none(): array {
    return [];
  }
}

final class MyTestCase extends TestCase {
  // error: InvalidDataProvider "ExternalProviders\ExternalProviderDeclaredReturnEmptyArrayReported\Datasets::none() provides no datasets for ExternalProviders\ExternalProviderDeclaredReturnEmptyArrayReported\MyTestCase::testSomething"
  #[DataProviderExternal(Datasets::class, 'none')]
  public function testSomething(int $value): void {
    $this->assertSame(1, $value);
  }
}
