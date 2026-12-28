<?php

namespace DataProviders\PsalterFixesDataProvidersParentAnotherClassTheirOwnFile;

abstract class BaseTestCase extends \PHPUnit\Framework\TestCase {
  public static function ofParent(): array {
    return [[1]];
  }
}

final class External {
  public static function ofExternal(): array {
    return [[1]];
  }
}
