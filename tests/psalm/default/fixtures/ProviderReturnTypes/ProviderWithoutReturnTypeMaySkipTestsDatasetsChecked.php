<?php

// A provider without a @return type that may skip the tests has its datasets checked

namespace ProviderReturnTypes\ProviderWithoutReturnTypeMaySkipTestsDatasetsChecked;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase
{
  public static function provide(): array {
    if (PHP_INT_SIZE < 8) {
      self::markTestSkipped('64 bit only');
    }

    return ['one' => ['x']];
  }

  // error: InvalidArgument "Argument 1 of ProviderReturnTypes\ProviderWithoutReturnTypeMaySkipTestsDatasetsChecked\MyTestCase::testSomething expects int, 'x' provided by ProviderReturnTypes\ProviderWithoutReturnTypeMaySkipTestsDatasetsChecked\MyTestCase::provide():(array{one: list{'x'}})"
  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}
