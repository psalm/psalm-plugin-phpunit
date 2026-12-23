--TEST--
Missing @covers and @uses targets are reported on the line of the tag
--ARGS--
--config=tests/psalm/default/psalm.xml
--FILE--
<?php
namespace CoversTargets\MissingCoversUsesTargetsReportedLineTag;
use PHPUnit\Framework\TestCase;

/** @psalm-pure */
final class Subject {
  /** @psalm-pure */
  public function run(): int {
    return 1;
  }
}

/** @psalm-pure */
function helper(): int {
  return 1;
}

/**
 * @covers \CoversTargets\MissingCoversUsesTargetsReportedLineTag\Typo
 * @uses \CoversTargets\MissingCoversUsesTargetsReportedLineTag\Subject::nope
 * @covers ::totl
 * @covers Subject
 * @covers \CoversTargets\MissingCoversUsesTargetsReportedLineTag\Subject::run Some description
 * @covers \CoversTargets\MissingCoversUsesTargetsReportedLineTag\helper
 */
final class MyTestCase extends TestCase {
  /**
   * @covers \CoversTargets\MissingCoversUsesTargetsReportedLineTag\Gone::method
   * @uses \CoversTargets\MissingCoversUsesTargetsReportedLineTag\Subject::run
   * @psalm-capabilities read-props
   */
  public function testSomething(): void {}
}
--EXPECT--
UndefinedClass on line 24: @covers target CoversTargets\MissingCoversUsesTargetsReportedLineTag\Typo does not exist
UndefinedMethod on line 25: @uses target CoversTargets\MissingCoversUsesTargetsReportedLineTag\Subject::nope is not defined
UndefinedFunction on line 26: @covers target ::totl is not defined
UndefinedClass on line 27: @covers target Subject does not exist
UndefinedClass on line 33: @covers target CoversTargets\MissingCoversUsesTargetsReportedLineTag\Gone does not exist
