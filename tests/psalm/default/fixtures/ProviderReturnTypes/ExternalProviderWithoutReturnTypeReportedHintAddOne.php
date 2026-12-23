<?php

// An external provider without a @return type is reported with a hint to add one

namespace ProviderReturnTypes\ExternalProviderWithoutReturnTypeReportedHintAddOne;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderExternal;

final class Provider
{
  /** @psalm-pure */
  // error: MixedReturnStatement "Providers must return iterable<array-key, array<array-key, mixed>>, possibly different array<array-key, mixed> provided; add a @return type to ProviderReturnTypes\ExternalProviderWithoutReturnTypeReportedHintAddOne\Provider::provide()"
  public static function provide(): array {
    return ['one' => [1]];
  }
}

final class MyTestCase extends TestCase
{
  #[DataProviderExternal(Provider::class, 'provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
