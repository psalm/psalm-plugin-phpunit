<?php

// A provider that rebinds its scope with a docblock is still checked

namespace ProviderReturnTypes\ProviderRebindsScopeDocblockStillChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  /** @psalm-pure */
  public static function provide(): array {
    /** @psalm-scope-this \stdClass */
    return ['one' => ['x']];
  }

  // error: InvalidArgument "Argument 1 of ProviderReturnTypes\ProviderRebindsScopeDocblockStillChecked\MyTestCase::testSomething expects int, 'x' provided by ProviderReturnTypes\ProviderRebindsScopeDocblockStillChecked\MyTestCase::provide():(array{one: list{'x'}})"
  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
