--TEST--
Other value annotations and class docblocks are checked too
--ARGS--
--config=tests/psalm/default/psalm.xml
--FILE--
<?php
namespace AnnotationParsing\OtherValueAnnotationsClassDocblocksCheckedToo;
use PHPUnit\Framework\TestCase;

/** @covers*/
final class MyTestCase extends TestCase
{
  /**
   * @depends
   * @group
   * @dataProvider(provide)
   */
  public function testFirst(): void {
    $this->expectNotToPerformAssertions();
  }
}
--EXPECT--
InvalidPhpUnitAnnotation on line 10: Annotation "@covers" has no value
InvalidPhpUnitAnnotation on line 14: Annotation "@depends" has no value
InvalidPhpUnitAnnotation on line 15: Annotation "@group" has no value
InvalidPhpUnitAnnotation on line 16: Annotation "@dataProvider" must be followed by a space and a value
