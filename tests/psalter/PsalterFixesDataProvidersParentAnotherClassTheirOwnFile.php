<?php

// Psalter fixes the data providers of a parent and of another class in their own file

namespace DataProviders\PsalterFixesDataProvidersParentAnotherClassTheirOwnFile;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;

final class FirstTestCase extends BaseTestCase {
  #[DataProvider('ofParent')]
  #[DataProviderExternal(External::class, 'ofExternal')]
  public function testFirst(int $int): void {
    $this->assertSame(1, $int);
  }
}

final class SecondTestCase extends BaseTestCase {
  #[DataProvider('ofParent')]
  #[DataProviderExternal(External::class, 'ofExternal')]
  public function testSecond(int $int): void {
    $this->assertSame(1, $int);
  }
}
