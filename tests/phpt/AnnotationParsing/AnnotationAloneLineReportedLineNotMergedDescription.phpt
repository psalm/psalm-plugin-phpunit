--TEST--
Annotation alone on its line is reported on that line, not merged with the description below
--ARGS--
--config=tests/psalm/default/psalm.xml
--FILE--
<?php
namespace AnnotationParsing\AnnotationAloneLineReportedLineNotMergedDescription;
use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase
{
  /**
   * @dataProvider
   * Some description of the test
   */
  public function testSomething(): void {
    $this->expectNotToPerformAssertions();
  }
}
--EXPECT--
InvalidPhpUnitAnnotation on line 13: Annotation "@dataProvider" has no value
