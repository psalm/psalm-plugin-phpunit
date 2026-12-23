<?php

// A provider without a @return type is checked for each dataset, with positional and named ones

namespace ProviderReturnTypes\ProviderWithoutReturnTypeCheckedEachDatasetPositional;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /** @psalm-pure */
  public static function provide(): iterable {
    yield 'positional' => [1, 'a'];
    yield 'named' => ['s' => 'b', 'i' => 2];
  }

  #[DataProvider('provide')]
  public function testSomething(int $i, string $s): void {
    $this->assertSame(1, $i);
    $this->assertSame('', $s);
  }
}
