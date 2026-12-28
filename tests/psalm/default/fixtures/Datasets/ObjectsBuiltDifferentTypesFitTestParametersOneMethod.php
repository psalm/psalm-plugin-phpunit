<?php

// Objects built with different types fit the test parameters of one method template

namespace Datasets\ObjectsBuiltDifferentTypesFitTestParametersOneMethod;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @template T
 * @psalm-immutable
 */
final class Box {
  /** @param T $value */
  public function __construct(public mixed $value) {}
}

final class MyTestCase extends TestCase {
  /**
   * @return list<array{Box<int>, Box<string>}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[new Box(1), new Box('a')]];
  }

  /**
   * @template T
   * @param Box<T> $a
   * @param Box<T> $b
   */
  #[DataProvider('provide')]
  public function testSomething(Box $a, Box $b): void {
    $this->assertNotSame($a, $b);
  }
}
