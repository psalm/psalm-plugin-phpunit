<?php

// A provider without a @return type that returns a mixed value is reported with a hint to add one

namespace ProviderReturnTypes\ProviderWithoutReturnTypeReturnsMixedValueReportedHint;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /** @psalm-pure */
  // error: MixedReturnStatement "Providers must return iterable<array-key, array<array-key, mixed>>, possibly different array<array-key, mixed> provided; add a @return type to ProviderReturnTypes\ProviderWithoutReturnTypeReturnsMixedValueReportedHint\MyTestCase::provide()"
  public static function provide(): array {
    return json_decode('[]', true); // error: MixedReturnStatement "Could not infer a return type"
  }

  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
