<?php

// A suppression on a trait covers the ignored docblock tags of its methods

namespace DocblockMetadata\SuppressionTraitCoversIgnoredDocblockTagsMethods;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  use SharedTests;
}
