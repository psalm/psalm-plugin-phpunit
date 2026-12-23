--TEST--
Malformed default class annotations are reported instead of validated as targets
--ARGS--
--config=tests/psalm/default/psalm.xml
--FILE--
<?php
namespace CoversTargets\MalformedDefaultClassAnnotationsReportedInstead;
use PHPUnit\Framework\TestCase;

/**
 * @coversDefaultClass(Subject)
 * @usesDefaultClass(Subject)
 */
final class MyTestCase extends TestCase {
  /** @psalm-capabilities read-props */
  public function testSomething(): void {}
}
--EXPECT--
InvalidPhpUnitAnnotation on line 11: Annotation "@coversDefaultClass" must be followed by a space and a value
InvalidPhpUnitAnnotation on line 12: Annotation "@usesDefaultClass" must be followed by a space and a value
