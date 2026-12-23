<?php

// A suppression on the test case does not cover ignored docblock tags in a trait file

namespace DocblockMetadata\SuppressionTestCaseDoesNotCoverIgnoredDocblockTagsTrait;

use PHPUnit\Framework\TestCase;

/**
 * @psalm-suppress IgnoredDocblockMetadata */ // error: UnusedPsalmSuppress "This suppression is never used"
final class MyTestCase extends TestCase {
  use SharedTests;
}
