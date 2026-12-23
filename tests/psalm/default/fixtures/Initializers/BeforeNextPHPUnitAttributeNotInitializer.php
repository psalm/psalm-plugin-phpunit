<?php

// @before next to a PHPUnit attribute is not an initializer

namespace Initializers\BeforeNextPHPUnitAttributeNotInitializer;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Group;

final class MyTestCase extends TestCase
{
  // error: PropertyNotSetInConstructor "Property Initializers\BeforeNextPHPUnitAttributeNotInitializer\MyTestCase::$cents is not defined in constructor of Initializers\BeforeNextPHPUnitAttributeNotInitializer\MyTestCase or in any private or final methods called in the constructor"
  private int $cents;

  /**
   * @before
   */
  #[Group('money')]
  public function initCents(): void {
    $this->cents = 100;
  }

  public function testCents(): void {
    $this->assertSame(100, $this->cents);
  }
}
