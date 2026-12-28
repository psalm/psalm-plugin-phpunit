<?php

// A template inside an invariant generic of a test parameter accepts a matching dataset

namespace Datasets\TemplateInsideInvariantGenericTestParameterAccepts;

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
   * @return list<array{Box<int>}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[new Box(1)]];
  }

  /**
   * @template T
   * @param Box<T> $box
   */
  #[DataProvider('provide')]
  public function testSomething(Box $box): void {
    $this->assertNotSame(0, $box->value);
  }
}
