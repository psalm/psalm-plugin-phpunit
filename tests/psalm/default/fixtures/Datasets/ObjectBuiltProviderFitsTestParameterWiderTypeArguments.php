<?php

// An object built by the provider fits a test parameter with wider type arguments

namespace Datasets\ObjectBuiltProviderFitsTestParameterWiderTypeArguments;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class T {}

final class MyTestCase extends TestCase {
  /**
   * @return iterable<string, array{\ArrayIterator<int<0, max>, T>, list<\ArrayObject<int, T>>}>
   * @psalm-pure
   */
  public static function declared(): iterable {
    yield 'All' => [new \ArrayIterator([new T()]), [new \ArrayObject([new T()])]];
  }

  /** @psalm-pure */
  public static function inferred(): iterable {
    yield 'All' => [new \ArrayIterator([new T()]), [new \ArrayObject([new T()])]];
  }

  /**
   * @param \ArrayIterator<array-key, T> $it
   * @param array<\ArrayObject<array-key, object>> $objects
   */
  #[DataProvider('declared')]
  #[DataProvider('inferred')]
  public function testSomething(\ArrayIterator $it, array $objects): void {}
}
