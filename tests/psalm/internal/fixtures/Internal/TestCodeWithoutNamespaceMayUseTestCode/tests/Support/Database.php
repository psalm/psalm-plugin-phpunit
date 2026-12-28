<?php

namespace Tests\TestCodeWithoutNamespaceMayUseTestCode;

final class Database
{
  public static int $resets = 0;

  public static function reset(): void
  {
    ++self::$resets;
  }
}

final class Clock {}

interface Resettable {}

trait Resets {}

abstract class DatabaseTestCase extends \PHPUnit\Framework\TestCase {}
