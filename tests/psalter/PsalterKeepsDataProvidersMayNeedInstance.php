<?php

// Psalter keeps data providers that may need an instance

namespace DataProviders\PsalterKeepsDataProvidersMayNeedInstance;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class BaseTestCase extends TestCase {
  public function two(): int {
    return 2;
  }
}

final class MyTestCase extends BaseTestCase {
  private function one(): int {
    return 1;
  }

  public static function three(): int {
    return 3;
  }

  public function usesThis(): array {
    return [[array_sum(array_map(fn(int $int): int => $int + $this->one(), [1]))]];
  }

  public function variable(): array {
    $name = 'this';
    return [[(int) ($$name === null)]];
  }

  public function compacted(): array {
    return [[count(compact('this'))]];
  }

  public function evaluated(): array {
    return [[(int) eval('return $this->one();')]];
  }

  public function included(): array {
    return [[(int) include 'one.php']];
  }

  public function parentCall(): array {
    return [[parent::two()]];
  }

  public function staticCall(): array {
    return [[static::three()]];
  }

  public function selfCall(): array {
    return [[self::one()]];
  }

  public function control(): array {
    return [[self::three()]];
  }

  #[DataProvider('usesThis')]
  #[DataProvider('variable')]
  #[DataProvider('compacted')]
  #[DataProvider('evaluated')]
  #[DataProvider('included')]
  #[DataProvider('parentCall')]
  #[DataProvider('staticCall')]
  #[DataProvider('selfCall')]
  #[DataProvider('control')]
  public function testAll(int $int): void {
    $this->assertGreaterThan(0, $int);
  }
}
