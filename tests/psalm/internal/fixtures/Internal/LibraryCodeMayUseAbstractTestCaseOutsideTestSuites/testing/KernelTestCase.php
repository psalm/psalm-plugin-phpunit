<?php

namespace Testing;

abstract class KernelTestCase extends \PHPUnit\Framework\TestCase
{
  public static function bootKernel(): void {}
}
