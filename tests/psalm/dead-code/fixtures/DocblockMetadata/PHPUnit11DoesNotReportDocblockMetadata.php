<?php

// PHPUnit 11 does not report docblock metadata

namespace DocblockMetadata\PHPUnit11DoesNotReportDocblockMetadata;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @test
   * @dataProvider provide
   * @group slow
   */
  public function itWorks(int $number): void {
    $this->assertSame(1, $number);
  }

  /**
   * @return list<array{int}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[1]];
  }
}
