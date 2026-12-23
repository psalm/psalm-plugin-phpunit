<?php

// Well formed value annotations are not reported

namespace AnnotationParsing\WellFormedValueAnnotationsNotReported;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  /** @dataProvider provide*/
  public function testWithProvider(int $int): void {
    $this->assertSame(1, $int);
  }

  /**
   * @depends	testWithProvider
   * @group	slow
   */
  public function testAfter(): void {
    $this->expectNotToPerformAssertions();
  }

  /**
   * @psalm-pure
   * @return list<array{int}>
   */
  public static function provide(): array {
    return [[1]];
  }
}
