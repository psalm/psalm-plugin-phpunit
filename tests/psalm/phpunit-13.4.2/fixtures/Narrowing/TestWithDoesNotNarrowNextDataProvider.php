<?php

// #[TestWith] does not narrow next to a data provider

namespace Narrowing\TestWithDoesNotNarrowNextDataProvider;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderClosure;
use PHPUnit\Framework\Attributes\TestWith;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  private const PROVIDER = 'provide';

  /**
   * @return iterable<int, array{mixed}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield ['a'];
  }

  #[DataProvider('provide')]
  #[TestWith([1])] // error: IgnoredTestWith "PHPUnit ignores #[TestWith] next to a data provider attribute"
  public function testReadable(mixed $value): void {
    $this->assertTrue(true);
    assertType('mixed', $value);
  }

  #[DataProvider(self::PROVIDER)]
  #[TestWith([1])] // error: IgnoredTestWith "PHPUnit ignores #[TestWith] next to a data provider attribute"
  public function testUnreadable(mixed $value): void {
    $this->assertTrue(true);
    assertType('mixed', $value);
  }

  #[DataProviderClosure(static function (): iterable { yield ['a']; })]
  #[TestWith([1])] // error: IgnoredTestWith "PHPUnit ignores #[TestWith] next to a data provider attribute"
  public function testClosure(mixed $value): void {
    $this->assertTrue(true);
    assertType('mixed', $value);
  }
}
