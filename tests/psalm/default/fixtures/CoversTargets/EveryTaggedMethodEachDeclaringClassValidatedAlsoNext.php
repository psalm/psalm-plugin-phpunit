<?php

// Every tagged method of each declaring class is validated, also next to untagged ones

namespace CoversTargets\EveryTaggedMethodEachDeclaringClassValidatedAlsoNext;

use PHPUnit\Framework\TestCase;

abstract class BaseTestCase extends TestCase {
  /**
   * @psalm-capabilities read-props
   * @covers ::missingFirst */ // error: UndefinedFunction "@covers target ::missingFirst is not defined"
  public function testFirst(): void {}

  /** @psalm-capabilities read-props */
  public function testPlain(): void {}

  /**
   * @psalm-capabilities read-props
   * @uses ::missingSecond */ // error: UndefinedFunction "@uses target ::missingSecond is not defined"
  public function testSecond(): void {}
}

abstract class MiddleTestCase extends BaseTestCase {
  /** @psalm-capabilities read-props */
  public function testMiddle(): void {}
}

final class ConcreteTestCase extends MiddleTestCase {
  /**
   * @psalm-capabilities read-props
   * @covers ::missingOwn */ // error: UndefinedFunction "@covers target ::missingOwn is not defined"
  public function testOwn(): void {}
}
