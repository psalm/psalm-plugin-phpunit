<?php

// Unknown @psalm tag does not hide @depends

namespace AnnotationParsing\UnknownPsalmTagDoesNotHideDepends;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testOne(): string {
    $this->assertTrue(true);
    return 'bar';
  }

  /**
   * @psalm-foo
   * @depends testOne
   * @dataProvider provide */ // error: TooFewArguments "Too few arguments for AnnotationParsing\UnknownPsalmTagDoesNotHideDepends\MyTestCase::testSecond - expecting at least 2, but saw 1 provided by AnnotationParsing\UnknownPsalmTagDoesNotHideDepends\MyTestCase::provide():(iterable<int, list{string}>)"
  // error: InvalidDocblock "Unrecognised annotation @psalm-foo"
  public function testSecond(string $foo, string $bar, string $baz): void {
    $this->assertSame($foo, $bar . $baz);
  }

  /**
   * @return iterable<int, array{string}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [['foo']];
  }
}
