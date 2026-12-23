<?php

// A trait without initializers still produces PropertyNotSetInConstructor

namespace Initializers\TraitWithoutInitializersStillProduces;

use PHPUnit\Framework\TestCase;

trait State {
  private int $x;
}

// error: PropertyNotSetInConstructor "Property Initializers\TraitWithoutInitializersStillProduces\MyTestCase::$x is not defined in constructor of Initializers\TraitWithoutInitializersStillProduces\MyTestCase or in any private or final methods called in the constructor"
final class MyTestCase extends TestCase {
  use State;
}
