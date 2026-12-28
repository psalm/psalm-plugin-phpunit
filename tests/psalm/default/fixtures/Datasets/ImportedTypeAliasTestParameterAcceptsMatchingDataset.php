<?php

// An imported type alias in a test parameter accepts a matching dataset

namespace Datasets\ImportedTypeAliasTestParameterAcceptsMatchingDataset;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** @psalm-type Options = array{host: string} */
final class Connection {}

/** @psalm-import-type Options from Connection */
final class MyTestCase extends TestCase {
  /**
   * @return list<array{array{host: string}}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[['host' => 'x']]];
  }

  /**
   * @param Options $options
   */
  #[DataProvider('provide')]
  public function testSomething(array $options): void {
    $this->assertSame('x', $options['host']);
  }
}
