<?php

// self in a trait test and its provider means the class using the trait

namespace Datasets\SelfTraitTestProviderMeansClassUsingTrait;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

trait ProvidesSelf {
  /**
   * @return list<array{class-string<self>}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[self::class]];
  }

  /**
   * @param class-string<self> $class
   */
  #[DataProvider('provide')]
  public function testSomething(string $class): void {
    $this->assertSame(self::class, $class);
  }
}

final class MyTestCase extends TestCase {
  use ProvidesSelf;
}
