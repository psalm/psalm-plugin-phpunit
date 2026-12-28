<?php

// Data provider made public by a trait adaptation is allowed

namespace DataProviders\DataProviderMadePublicTraitAdaptationAllowed;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

/** @psalm-pure */
trait Provides {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  protected static function provide() {
    yield [1];
  }
}

final class MyTestCase extends TestCase {
  use Provides {
    provide as public;
  }

  #[Attributes\DataProvider('provide')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
