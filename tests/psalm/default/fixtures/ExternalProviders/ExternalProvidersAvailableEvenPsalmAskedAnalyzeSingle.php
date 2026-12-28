<?php

// External providers are available even when Psalm is asked to analyze single test case

namespace ExternalProviders\ExternalProvidersAvailableEvenPsalmAskedAnalyzeSingle;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @psalm-capabilities read-props
   */
  #[\PHPUnit\Framework\Attributes\DataProviderExternal(External::class, 'provide')]
  public function testSomething(int $_p): void {}
}
