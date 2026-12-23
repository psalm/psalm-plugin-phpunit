<?php

// Psalter keeps assertion callables passed to array_map()

namespace Assertions\PsalterKeepsAssertionCallablesPassedArrayMap;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  public function testCallable(): void {
    array_map([$this, 'assertEquals'], [1, 2], [1, 2]);
  }
}
