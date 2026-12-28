<?php

// The signature of an implemented provider is checked for a test with a dependency or in a generic test case

namespace DataProviders\SignatureImplementedProviderCheckedTestDependency;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;

/** @template T */
abstract class GenericTestCase extends TestCase {
  /** @return list<array{T}> */
  abstract public function amounts(): array;

  /** @param T $cents */
  #[DataProvider('amounts')]
  public function testAmount($cents): void {}
}

/** @extends GenericTestCase<int> */
final class MyGenericTestCase extends GenericTestCase {
  /** @return list<array{int}> */
  #[\Override]
  // error: InvalidDataProvider "Data provider method DataProviders\SignatureImplementedProviderCheckedTestDependency\MyGenericTestCase::amounts must be static"
  public function amounts(): array {
    return [[100]];
  }
}

abstract class DependingTestCase extends TestCase {
  /** @return list<array{int}> */
  abstract public function amounts(): array;

  public function testCurrency(): string {
    return 'EUR';
  }

  #[Depends('testCurrency')]
  #[DataProvider('amounts')]
  public function testAmount(int $cents, string $currency): void {}
}

final class MyDependingTestCase extends DependingTestCase {
  /** @return list<array{int}> */
  #[\Override]
  // error: InvalidDataProvider "Data provider method DataProviders\SignatureImplementedProviderCheckedTestDependency\MyDependingTestCase::amounts must be static"
  public function amounts(): array {
    return [[100]];
  }
}
