<?php

// Psalter fixes the data providers of a parent and of another class in their own file (the other file)

namespace DataProviders\PsalterFixesDataProvidersParentAnotherClassTheirOwnFile;

abstract class BaseTestCase extends \PHPUnit\Framework\TestCase {
  protected function ofParent(): array {
    return [[1]];
  }
}

final class External {
  private function ofExternal(): array {
    return [[1]];
  }
}
