<?php

// External providers are available even when Psalm is asked to analyze single test case

namespace ExternalProviders\ExternalProvidersAvailableEvenPsalmAskedAnalyzeSingle;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @dataProvider External::provide
   * @psalm-capabilities read-props
   */
  public function testSomething(int $_p): void {}
}
