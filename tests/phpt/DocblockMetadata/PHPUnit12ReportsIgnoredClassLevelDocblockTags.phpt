--TEST--
PHPUnit 12 reports ignored class level docblock tags
--ARGS--
--config=tests/psalm/phpunit-12.5.40/psalm.xml
--FILE--
<?php
namespace DocblockMetadata\PHPUnit12ReportsIgnoredClassLevelDocblockTags;
use PHPUnit\Framework\TestCase;

/**
 * @covers \DocblockMetadata\PHPUnit12ReportsIgnoredClassLevelDocblockTags\MyTestCase
 * @group slow
 */
final class MyTestCase extends TestCase {
  public function testSomething(): void {
    $this->assertTrue(true);
  }
}
--EXPECT--
IgnoredDocblockMetadata on line 11: PHPUnit 12 ignores the @covers docblock tag, use #[CoversClass], #[CoversMethod] or #[CoversFunction] instead
IgnoredDocblockMetadata on line 12: PHPUnit 12 ignores the @group docblock tag, use #[Group] instead
