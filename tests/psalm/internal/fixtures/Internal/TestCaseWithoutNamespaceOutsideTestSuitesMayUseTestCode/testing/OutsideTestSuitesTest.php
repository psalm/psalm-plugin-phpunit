<?php

final class OutsideTestSuitesTest extends \PHPUnit\Framework\TestCase
{
  public function testSomething(): void
  {
    \Tests\TestCaseWithoutNamespaceOutsideTestSuitesMayUseTestCode\OtherTest::help();
    $this->assertTrue(true);
  }
}
