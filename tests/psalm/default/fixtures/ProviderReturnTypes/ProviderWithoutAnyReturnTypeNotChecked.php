<?php

// A provider without any return type is not checked

namespace ProviderReturnTypes\ProviderWithoutAnyReturnTypeNotChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /** @psalm-pure */
  // error: MissingReturnType "Method ProviderReturnTypes\ProviderWithoutAnyReturnTypeNotChecked\MyTestCase::provide does not have a return type, expecting array{one: list{'x'}}"
  public static function provide() {
    return ['one' => ['x']];
  }

  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
