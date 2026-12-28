<?php

// Providers returning nullable generator are ok

namespace ProviderReturnTypes\ProvidersReturningNullableGeneratorOk;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

final class MyTestCase extends TestCase {
  /**
   * @return ?\Generator<array-key, array<array-key,int>>
   * @psalm-pure
   */
  public static function provide(): ?\Generator {
    return null;
  }
  /**
   * @psalm-capabilities read-props
   */
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $_p): void {}
}
