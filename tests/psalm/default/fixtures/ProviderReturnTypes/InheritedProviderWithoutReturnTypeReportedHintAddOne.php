<?php

// An inherited provider without a @return type is reported with a hint to add one

namespace ProviderReturnTypes\InheritedProviderWithoutReturnTypeReportedHintAddOne;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class BaseTest extends TestCase
{
  /** @psalm-pure */
  // error: MixedReturnStatement "Providers must return iterable<array-key, array<array-key, mixed>>, possibly different iterable[pure]<mixed, mixed> provided; add a @return type to ProviderReturnTypes\InheritedProviderWithoutReturnTypeReportedHintAddOne\BaseTest::provide()"
  public static function provide(): iterable {
    yield 'one' => [1];
  }
}

final class MyTestCase extends BaseTest
{
  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
