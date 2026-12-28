<?php

// Providers whose body provides no datasets are reported

namespace ProviderReturnTypes\ProvidersWhoseBodyProvidesNoDatasetsReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /** @psalm-pure */
  public static function native(): array {
    return [];
  }

  /**
   * @return list<array{int}>
   * @psalm-pure
   */
  public static function documented(): array {
    return [];
  }

  // error: InvalidDataProvider "ProviderReturnTypes\ProvidersWhoseBodyProvidesNoDatasetsReported\MyTestCase::native() provides no datasets for ProviderReturnTypes\ProvidersWhoseBodyProvidesNoDatasetsReported\MyTestCase::testNative"
  #[DataProvider('native')]
  public function testNative(int $value): void {
    $this->assertSame(1, $value);
  }

  // error: InvalidDataProvider "ProviderReturnTypes\ProvidersWhoseBodyProvidesNoDatasetsReported\MyTestCase::documented() provides no datasets for ProviderReturnTypes\ProvidersWhoseBodyProvidesNoDatasetsReported\MyTestCase::testDocumented"
  #[DataProvider('documented')]
  public function testDocumented(int $value): void {
    $this->assertSame(1, $value);
  }
}
