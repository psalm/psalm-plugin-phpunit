<?php

// A provider with a yield from is reported with a hint to add a @return type

namespace ProviderReturnTypes\ProviderYieldReportedHintAddReturnType;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /** @psalm-pure */
  // error: MixedReturnStatement "Providers must return iterable<array-key, array<array-key, mixed>>, possibly different iterable[pure]<mixed, mixed> provided; add a @return type to ProviderReturnTypes\ProviderYieldReportedHintAddReturnType\MyTestCase::provide()"
  public static function provide(): iterable {
    yield from ['one' => [1]];
  }

  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
