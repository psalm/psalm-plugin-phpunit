<?php

// An imported type alias in a test parameter is expanded in the provider check

namespace Datasets\ImportedTypeAliasTestParameterExpandedProviderCheck;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** @psalm-type Options = array{host: string} */
final class Connection {}

/** @psalm-import-type Options from Connection */
final class MyTestCase extends TestCase {
  /**
   * @return list<array{array<string, string>}>
   * @psalm-pure
   */
  public static function provide(): array {
    return [[['host' => 'x']]];
  }

  /**
   * @param Options $options
   */
  // error: ArgumentTypeCoercion "Argument 1 of Datasets\ImportedTypeAliasTestParameterExpandedProviderCheck\MyTestCase::testAlias expects array{host: string}, but parent type array<string, string> provided by Datasets\ImportedTypeAliasTestParameterExpandedProviderCheck\MyTestCase::provide():(list<list{array<string, string>}>)"
  #[DataProvider('provide')]
  public function testAlias(array $options): void {
    $this->assertSame('x', $options['host']);
  }

  /**
   * @param array{host: string} $options
   */
  // error: ArgumentTypeCoercion "Argument 1 of Datasets\ImportedTypeAliasTestParameterExpandedProviderCheck\MyTestCase::testShape expects array{host: string}, but parent type array<string, string> provided by Datasets\ImportedTypeAliasTestParameterExpandedProviderCheck\MyTestCase::provide():(list<list{array<string, string>}>)"
  #[DataProvider('provide')]
  public function testShape(array $options): void {
    $this->assertSame('x', $options['host']);
  }
}
