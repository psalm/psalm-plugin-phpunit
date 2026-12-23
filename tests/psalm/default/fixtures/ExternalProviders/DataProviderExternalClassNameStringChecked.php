<?php

// #[DataProviderExternal] with a class name string is checked

namespace ExternalProviders\DataProviderExternalClassNameStringChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-pure */
final class External {
  /**
   * @return iterable<string, array<int,string>>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield "dataset name" => ["1"];
  }
}

final class MyTestCase extends TestCase {
  // error: InvalidArgument "Argument 1 of ExternalProviders\DataProviderExternalClassNameStringChecked\MyTestCase::testSomething expects int, string provided by ExternalProviders\DataProviderExternalClassNameStringChecked\External::provide():(iterable[pure]<string, array<int, string>>)"
  // error: ArgumentTypeCoercion "Argument 1 of PHPUnit\Framework\Attributes\DataProviderExternal::__construct expects class-string, but parent type 'ExternalProviders\\DataProviderExternalClassNameStringChecked\\External' provided"
  #[Attributes\DataProviderExternal('ExternalProviders\DataProviderExternalClassNameStringChecked\External', 'provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
