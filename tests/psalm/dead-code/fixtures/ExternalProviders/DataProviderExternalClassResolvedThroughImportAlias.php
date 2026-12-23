<?php

// #[DataProviderExternal] class is resolved through an import alias and named arguments

namespace ExternalProviders\DataProviderExternalClassResolvedThroughImportAlias;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProviderExternal as Ext;
use ExternalProviders\DataProviderExternalClassResolvedThroughImportAlias\External as Provider;

/** @psalm-pure */
final class External {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function provide() {
    yield [1];
  }
}

final class MyTestCase extends TestCase {
  #[Ext(methodName: 'provide', className: Provider::class)]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
