<?php

// Other methods and classes need the Override attribute when the option is off

namespace FixtureMethodOverrides\OtherMethodsClassesNeedOverrideAttributeOptionOff;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  /** @psalm-pure */
  protected function timeout(): int {
    return 1;
  }
}

final class MyTestCase extends BaseTestCase {
  /** @psalm-pure */
  // error: MissingOverrideAttribute "Method FixtureMethodOverrides\OtherMethodsClassesNeedOverrideAttributeOptionOff\MyTestCase::timeout should have the "Override" attribute"
  protected function timeout(): int {
    return parent::timeout() + 1;
  }
}

class Service {
  /** @psalm-pure */
  protected function setUp(): int {
    return 1;
  }
}

final class ChildService extends Service {
  /** @psalm-pure */
  // error: MissingOverrideAttribute "Method FixtureMethodOverrides\OtherMethodsClassesNeedOverrideAttributeOptionOff\ChildService::setUp should have the "Override" attribute"
  protected function setUp(): int {
    return parent::setUp() + 1;
  }
}
