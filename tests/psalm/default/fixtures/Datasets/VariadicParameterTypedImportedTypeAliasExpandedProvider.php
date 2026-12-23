<?php

// A variadic parameter typed with an imported type alias is expanded in the provider check

namespace Datasets\VariadicParameterTypedImportedTypeAliasExpandedProvider;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** @psalm-type Options = array{host: string} */
final class Connection {}

/** @psalm-import-type Options from Connection */
final class MyTestCase extends TestCase {
  /**
   * @return list<array{array<string, string>, array<string, string>}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[['host' => 'x'], ['host' => 'y']]];
  }

  /**
   * @param Options ...$options
   */
  // error: ArgumentTypeCoercion "Argument 1 of Datasets\VariadicParameterTypedImportedTypeAliasExpandedProvider\MyTestCase::testSomething expects array{host: string}, but parent type array<string, string> provided by Datasets\VariadicParameterTypedImportedTypeAliasExpandedProvider\MyTestCase::provide():(list<list{array<string, string>, array<string, string>}>)"
  // error: ArgumentTypeCoercion "Argument 2 of Datasets\VariadicParameterTypedImportedTypeAliasExpandedProvider\MyTestCase::testSomething expects array{host: string}, but parent type array<string, string> provided by Datasets\VariadicParameterTypedImportedTypeAliasExpandedProvider\MyTestCase::provide():(list<list{array<string, string>, array<string, string>}>)"
  #[DataProvider('provide')]
  public function testSomething(array ...$options): void {
    $this->assertNotEmpty($options);
  }
}
