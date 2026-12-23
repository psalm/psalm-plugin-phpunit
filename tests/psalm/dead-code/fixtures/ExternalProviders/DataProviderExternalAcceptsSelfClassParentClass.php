<?php

// #[DataProviderExternal] accepts self::class and parent::class

namespace ExternalProviders\DataProviderExternalAcceptsSelfClassParentClass;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes;

abstract class BaseTestCase extends TestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function base() {
    yield [1];
  }
}

final class MyTestCase extends BaseTestCase {
  /**
   * @return iterable<int,array<int,int>>
   * @psalm-pure
   */
  public static function own() {
    yield [1];
  }

  #[Attributes\DataProviderExternal(self::class, 'own')]
  #[Attributes\DataProviderExternal(parent::class, 'base')]
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }
}
