<?php

namespace Assertions\PsalterKeepsAssertionCallablesPassedArrayMap;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testCallable(): void {
    array_map([$this, 'assertEquals'], [1, 2], [1, 2]);
  }
}
