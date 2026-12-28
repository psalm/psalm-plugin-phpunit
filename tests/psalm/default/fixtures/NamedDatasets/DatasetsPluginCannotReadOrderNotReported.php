<?php

// Datasets that the plugin cannot read in order are not reported

namespace NamedDatasets\DatasetsPluginCannotReadOrderNotReported;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  private const NAME = 'b';

  /**
   * @return iterable<int, array{0: int, b: string}>
   * @psalm-pure
   */
  public static function positionalFirst(): iterable {
    return [[0 => 1, 'b' => 'x'], [1, 'b' => 'y']];
  }

  /**
   * @return iterable<int, array{0: int, 1: string}>
   * @psalm-pure
   */
  public static function allPositional(): iterable {
    return [[1, 'x'], [0 => 2, 1 => 'y']];
  }

  /**
   * @return iterable<int, array{a: int, b: string}>
   * @psalm-pure
   */
  public static function allNamed(): iterable {
    yield ['a' => 1, 'b' => 'x'];
  }

  /**
   * @return iterable<int, array{0: int, b: string}>
   * @psalm-pure
   */
  public static function unknownKey(): iterable {
    return [[self::NAME => 'x', 0 => 1]];
  }

  /**
   * @return iterable<int, array{0: int, b: string}>
   * @psalm-pure
   */
  public static function unpacked(): iterable {
    $named = ['b' => 'x'];

    return [[...$named, 0 => 1]];
  }

  /**
   * @return iterable<int, array{0: int, b: string}>
   * @psalm-pure
   */
  public static function built(): iterable {
    $dataset = ['b' => 'x', 0 => 1];

    return [$dataset];
  }

  /**
   * @return iterable<int, array{0: int, b: string}>
   * @psalm-pure
   */
  public static function delegating(): iterable {
    return self::built();
  }

  /**
   * @return iterable<array-key, array{0: int, 1: string}>
   * @psalm-pure
   */
  public static function spreadReturn(): iterable {
    return [...['case' => [1, 'x'], [2, 'y']]];
  }

  /**
   * @return \Generator<array-key, array{0: int, 1: string}, mixed, mixed>
   * @psalm-pure
   */
  public static function spreadYield(): \Generator {
    yield from [...['case' => [1, 'x'], [2, 'y']]];
  }

  /**
   * @return iterable<int, array{0: int, 1: int}>
   * @psalm-pure
   */
  public static function numericKeys(): iterable {
    return [['1' => 2, 0 => 1]];
  }

  /**
   * @return \Generator<int, array{0: int, b: string}, mixed, mixed>
   * @psalm-pure
   */
  public static function generator(): \Generator {
    yield [0 => 1, 'b' => 'x'];

    return [['b' => 'x', 0 => 1]];
  }

  #[DataProvider('positionalFirst')]
  #[DataProvider('allPositional')]
  #[DataProvider('allNamed')]
  #[DataProvider('unknownKey')]
  #[DataProvider('unpacked')]
  #[DataProvider('built')]
  #[DataProvider('delegating')]
  #[DataProvider('generator')]
  #[DataProvider('spreadReturn')]
  #[DataProvider('spreadYield')]
  public function testSomething(int $a, string $b): void {
    $this->assertNotEmpty($a . $b);
  }

  #[DataProvider('numericKeys')]
  public function testNumericKeys(int $a, int $b): void {
    $this->assertNotSame($a, $b);
  }
}
