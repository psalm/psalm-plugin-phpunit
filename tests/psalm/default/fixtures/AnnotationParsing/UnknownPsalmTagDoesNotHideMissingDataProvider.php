<?php

// Unknown @psalm tag does not hide a missing @dataProvider

namespace AnnotationParsing\UnknownPsalmTagDoesNotHideMissingDataProvider;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @psalm-foo
   * @dataProvider provide */ // error: UndefinedMethod "Provider method AnnotationParsing\UnknownPsalmTagDoesNotHideMissingDataProvider\MyTestCase::provide is not defined"
  public function testSomething(int $int): void { // error: InvalidDocblock "Unrecognised annotation @psalm-foo"
    $this->assertSame(1, $int);
  }
}
