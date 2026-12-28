<?php

// A test parameter typed with an imported type alias is narrowed to the dataset type

namespace Datasets\TestParameterTypedImportedTypeAliasNarrowedDatasetType;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

use function Psalm\Testing\assertType;

/** @psalm-type Options = array{host: string} */
final class Connection {}

/** @psalm-import-type Options from Connection */
final class MyTestCase extends TestCase {
  /**
   * @return list<array{array{host: 'x'}}>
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
    $this->expectNotToPerformAssertions();
    assertType('array{host: \'x\'}', $options);
  }
}
