<?php

// Constants and enum cases of a #[TestWith] dataset have their own types

namespace Datasets\ConstantsEnumCasesTestWithDatasetHaveTheirOwnTypes;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestWith;

enum Suit {
  case Hearts;
}

final class MyTestCase extends TestCase {
  private const NAME = 'name';

  #[TestWith([PHP_INT_MAX, self::NAME, Suit::Hearts])]
  public function testSomething(int $max, string $name, Suit $suit): void {
    $this->assertSame([PHP_INT_MAX, 'name', Suit::Hearts], [$max, $name, $suit]);
  }
}
