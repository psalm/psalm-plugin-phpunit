<?php

// A testWith annotation with its datasets on the following lines is not reported

namespace AnnotationParsing\TestWithAnnotationDatasetsFollowingLinesNotReported;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  /**
   * @testWith
   *   [1]
   *   [2]
   */
  public function testMultiline(int $int): void {
    $this->assertSame(1, $int % 2);
  }

  /**
   * @testWith [1]
   *           [3]
   */
  public function testSameLine(int $int): void {
    $this->assertSame(1, $int % 2);
  }
}
