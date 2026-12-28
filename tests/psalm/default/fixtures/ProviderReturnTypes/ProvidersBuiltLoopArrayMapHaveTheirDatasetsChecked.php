<?php

// Providers built in a loop or with array_map have their datasets checked

namespace ProviderReturnTypes\ProvidersBuiltLoopArrayMapHaveTheirDatasetsChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /** @psalm-pure */
  public static function provideLoop(): array {
    $data = [];
    foreach ([1, 2] as $i) {
      $data['k' . $i] = [$i];
    }

    return $data;
  }

  /** @psalm-pure */
  public static function provideMap(): array {
    return array_map(static fn(int $i): array => [$i], [1, 2]);
  }

  #[DataProvider('provideLoop')]
  #[DataProvider('provideMap')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
