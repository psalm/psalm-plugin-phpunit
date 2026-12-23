<?php

// Missing external provider classes are reported

namespace ExternalProviders\MissingExternalProviderClassesReported;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /**
   * @psalm-capabilities read-props
   * @dataProvider External::provide */ // error: UndefinedClass "Class ExternalProviders\MissingExternalProviderClassesReported\External does not exist"
  public function testSomething(int $_p): void {}
}
