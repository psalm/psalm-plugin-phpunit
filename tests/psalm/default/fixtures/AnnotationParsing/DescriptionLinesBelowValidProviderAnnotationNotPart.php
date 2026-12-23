<?php

// Description lines below a valid provider annotation are not part of the provider name

namespace AnnotationParsing\DescriptionLinesBelowValidProviderAnnotationNotPart;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  /**
   * @dataProvider provide
   * more words about it
   */
  public function testSomething(int $int): void {
    $this->assertSame(1, $int);
  }

  /**
   * @psalm-pure
   * @return list<array{int}>
   */
  public static function provide(): array {
    return [[1]];
  }
}
