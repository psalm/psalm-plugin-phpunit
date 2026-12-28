<?php

namespace Tests\TestCaseWithoutNamespaceOutsideTestSuitesMayUseTestCode;

final class OtherTest extends \PHPUnit\Framework\TestCase
{
  public static function help(): void {}
}
