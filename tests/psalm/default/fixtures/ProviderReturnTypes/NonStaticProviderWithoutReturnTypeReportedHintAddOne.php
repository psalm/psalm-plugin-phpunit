<?php

// A non-static provider without a @return type is reported with a hint to add one

namespace ProviderReturnTypes\NonStaticProviderWithoutReturnTypeReportedHintAddOne;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /** @psalm-pure */
  // error: MixedReturnStatement "Providers must return iterable<array-key, array<array-key, mixed>>, possibly different array<array-key, mixed> provided; add a @return type to ProviderReturnTypes\NonStaticProviderWithoutReturnTypeReportedHintAddOne\MyTestCase::provide()"
  public function provide(): array {
    return ['one' => [1]];
  }

  // error: InvalidDataProvider "Data provider method ProviderReturnTypes\NonStaticProviderWithoutReturnTypeReportedHintAddOne\MyTestCase::provide must be static"
  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
