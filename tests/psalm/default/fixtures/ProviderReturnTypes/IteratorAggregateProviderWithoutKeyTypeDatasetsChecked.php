<?php

// An IteratorAggregate provider without a key type has its datasets checked

namespace ProviderReturnTypes\IteratorAggregateProviderWithoutKeyTypeDatasetsChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @implements \IteratorAggregate<array{int}>
 * @psalm-immutable
 */
final class Datasets implements \IteratorAggregate {
  #[\Override]
  public function getIterator(): \Iterator {
    return new \ArrayIterator([[1]]);
  }
}

final class MyTestCase extends TestCase
{
  /**
   * @return Datasets
   * @psalm-pure
   */
  public static function provide(): Datasets {
    return new Datasets();
  }

  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
