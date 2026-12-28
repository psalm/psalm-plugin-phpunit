<?php

// A provider without a @return type with datasets of an unknown type is reported with a hint to add one

namespace ProviderReturnTypes\ProviderWithoutReturnTypeDatasetsUnknownTypeReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /** @psalm-pure */
  // error: MixedReturnStatement "Providers must return iterable<array-key, array<array-key, mixed>>, possibly different array<array-key, mixed> provided; add a @return type to ProviderReturnTypes\ProviderWithoutReturnTypeDatasetsUnknownTypeReported\MyTestCase::provide()"
  public static function provide(): array {
    return ['one' => [json_decode('1', true)]];
  }

  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
