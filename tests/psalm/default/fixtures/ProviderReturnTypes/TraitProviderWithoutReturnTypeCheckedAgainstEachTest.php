<?php

// A trait provider without a @return type is checked against each test case using it

namespace ProviderReturnTypes\TraitProviderWithoutReturnTypeCheckedAgainstEachTest;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

trait Provides
{
  /** @psalm-pure */
  public static function provide(): array {
    return ['one' => [self::class]];
  }
}

final class IntTest extends TestCase
{
  use Provides;

  // error: InvalidArgument "Argument 1 of ProviderReturnTypes\TraitProviderWithoutReturnTypeCheckedAgainstEachTest\IntTest::testSomething expects int, ProviderReturnTypes\TraitProviderWithoutReturnTypeCheckedAgainstEachTest\IntTest::class provided by ProviderReturnTypes\TraitProviderWithoutReturnTypeCheckedAgainstEachTest\Provides::provide():(array{one: list{ProviderReturnTypes\TraitProviderWithoutReturnTypeCheckedAgainstEachTest\IntTest::class}})"
  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
  }
}

final class StringTest extends TestCase
{
  use Provides;

  #[DataProvider('provide')]
  public function testSomething(string $s): void {
    $this->assertSame('', $s);
  }
}
