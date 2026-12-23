<?php

// An imported type alias in a test parameter is expanded for named and unknown length datasets

namespace Datasets\ImportedTypeAliasTestParameterExpandedNamedUnknown;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** @psalm-type Options = array{host: string} */
final class Connection {}

/** @psalm-import-type Options from Connection */
final class MyTestCase extends TestCase {
  /**
   * @return list<array{options: array<string, string>}>
   * @psalm-pure
   */
  public static function named(): array {
    return [['options' => ['host' => 'x']]];
  }

  /**
   * @return list<array<int, array<string, string>>>
   * @psalm-pure
   */
  public static function lengthless(): array {
    return [[['host' => 'x']]];
  }

  /**
   * @param Options $options
   */
  // error: ArgumentTypeCoercion "Argument 1 ($options) of Datasets\ImportedTypeAliasTestParameterExpandedNamedUnknown\MyTestCase::testNamed expects array{host: string}, but parent type array<string, string> provided by Datasets\ImportedTypeAliasTestParameterExpandedNamedUnknown\MyTestCase::named():(list<array{options: array<string, string>}>)"
  #[DataProvider('named')]
  public function testNamed(array $options): void {
    $this->assertSame('x', $options['host']);
  }

  /**
   * @param Options $options
   */
  // error: ArgumentTypeCoercion "Argument 1 of Datasets\ImportedTypeAliasTestParameterExpandedNamedUnknown\MyTestCase::testLengthless expects array{host: string}, but parent type array<string, string> provided by Datasets\ImportedTypeAliasTestParameterExpandedNamedUnknown\MyTestCase::lengthless():(list<array<int, array<string, string>>>)"
  #[DataProvider('lengthless')]
  public function testLengthless(array $options): void {
    $this->assertSame('x', $options['host']);
  }
}
