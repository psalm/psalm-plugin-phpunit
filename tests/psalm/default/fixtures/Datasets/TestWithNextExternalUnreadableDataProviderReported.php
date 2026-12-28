<?php

// #[TestWith] next to an external or unreadable data provider is reported as ignored

namespace Datasets\TestWithNextExternalUnreadableDataProviderReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\TestWith;

final class Provider {
  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [[1]];
  }
}

final class MyTestCase extends TestCase {
  private const NAME = 'provide';

  /**
   * @return iterable<int, array{int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [[1]];
  }

  #[DataProviderExternal(Provider::class, 'provide')]
  #[TestWith([2])] // error: IgnoredTestWith "PHPUnit ignores #[TestWith] next to a data provider attribute"
  public function testExternal(int $value): void {
    $this->assertSame(1, $value);
  }

  #[DataProvider(self::NAME)]
  #[TestWith([2])] // error: IgnoredTestWith "PHPUnit ignores #[TestWith] next to a data provider attribute"
  public function testUnreadable(int $value): void {
    $this->assertSame(1, $value);
  }
}
