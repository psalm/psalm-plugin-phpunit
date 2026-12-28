<?php

// PHPUnit 12 keeps attribute metadata working

namespace DocblockMetadata\PHPUnit12KeepsAttributeMetadataWorking;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class MyTestCase extends TestCase {
  #[Test]
  #[DataProvider('provide')]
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
