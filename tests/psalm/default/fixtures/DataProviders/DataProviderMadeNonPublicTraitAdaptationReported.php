<?php

// Data provider made non-public by a trait adaptation is reported

namespace DataProviders\DataProviderMadeNonPublicTraitAdaptationReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-pure */
trait Provides {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function provide() {
    yield [1];
  }
}

final class MyTestCase extends TestCase {
  use Provides {
    provide as protected;
  }

  // error: InvalidDataProvider "Data provider method DataProviders\DataProviderMadeNonPublicTraitAdaptationReported\MyTestCase::provide must be public"
  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
