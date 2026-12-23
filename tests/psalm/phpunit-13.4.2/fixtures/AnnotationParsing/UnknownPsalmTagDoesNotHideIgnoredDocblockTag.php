<?php

// Unknown @psalm tag does not hide an ignored docblock tag

namespace AnnotationParsing\UnknownPsalmTagDoesNotHideIgnoredDocblockTag;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @psalm-foo
   * @group slow */ // error: IgnoredDocblockMetadata "PHPUnit 12 ignores the @group docblock tag, use #[Group] instead"
  public function testSlow(): void { // error: InvalidDocblock "Unrecognised annotation @psalm-foo"
    $this->assertTrue(true);
  }
}
