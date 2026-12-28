<?php

namespace Tests\LibraryCodeUsingClassNamedByTestCodeReported;

final class HelperTest extends \PHPUnit\Framework\TestCase
{
  public function testSomething(): void
  {
    $this->assertEquals(new Helper(), new Helper());
  }
}
