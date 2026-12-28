<?php

// PHPUnit 12 no longer treats docblock tags as test and provider usage

namespace DocblockMetadata\PHPUnit12NoLongerTreatsDocblockTagsTestProviderUsage;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @test */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @test docblock tag, use #[Test] instead"
  // error: PossiblyUnusedMethod "Cannot find any calls to method DocblockMetadata\PHPUnit12NoLongerTreatsDocblockTagsTestProviderUsage\MyTestCase::itWorks"
  public function itWorks(): void {
    $this->assertTrue(true);
  }

  /**
   * @dataProvider provide */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @dataProvider docblock tag, use #[DataProvider] or #[DataProviderExternal] instead"
  public function testProvided(int $number): void {
    $this->assertSame(1, $number);
  }

  /**
   * @return list<array{int}>
   * @psalm-pure
   */
  // error: PossiblyUnusedMethod "Cannot find any calls to method DocblockMetadata\PHPUnit12NoLongerTreatsDocblockTagsTestProviderUsage\MyTestCase::provide"
  public static function provide(): array {
    return [[1]];
  }
}
