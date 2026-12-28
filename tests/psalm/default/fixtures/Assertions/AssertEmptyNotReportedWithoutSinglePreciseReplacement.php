<?php

// assertEmpty is not reported without a single precise replacement

namespace Assertions\AssertEmptyNotReportedWithoutSinglePreciseReplacement;

use PHPUnit\Framework\TestCase;

use function count as size;

/** @api */
class Open {}

/**
 * @api
 * @final
 */
class DocblockFinal {}

final class Bag implements \Countable {
  /** @psalm-mutation-free */
  #[\Override]
  public function count(): int { return 0; }
}

final class MyTestCase extends TestCase {
  public function check(string $string, float $float, mixed $mixed, ?int $int, ?string $text, ?array $array, iterable $iterable): void {
    self::assertEmpty($string);
    self::assertEmpty($float);
    self::assertEmpty($mixed);
    self::assertEmpty($int);
    self::assertEmpty($text);
    self::assertEmpty($array);
    self::assertEmpty($iterable);
  }

  /**
   * @param null $null
   * @param array{} $nothing
   */
  public function alwaysFalsy(mixed $null, array $nothing): void {
    self::assertEmpty($null);
    self::assertEmpty($nothing);
  }

  public function objects(?Open $open, ?DocblockFinal $final, ?Bag $bag, ?\DateTimeImmutable $date, ?\Stringable $stringable): void {
    self::assertEmpty($open);
    self::assertEmpty($final);
    self::assertEmpty($bag);
    self::assertEmpty($date);
    self::assertEmpty($stringable);
  }

  /** @param list<int> $list */
  public function syntax(array $list, bool $flag): void {
    self::assertEmpty($list[0]);
    self::assertEmpty(count($list));
    self::assertEmpty(size($list));
    // error: NamedArgumentNotAllowed "Method Assertions\AssertEmptyNotReportedWithoutSinglePreciseReplacement\MyTestCase::assertEmpty called with named argument actual"
    self::assertEmpty(actual: $flag);
    self::assertEmpty(...[$flag]);
    array_map(self::assertEmpty(...), $list);
  }
}
