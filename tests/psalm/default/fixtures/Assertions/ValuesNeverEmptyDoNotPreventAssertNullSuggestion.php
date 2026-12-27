<?php

// values that are never empty do not prevent an assertNull suggestion

namespace Assertions\ValuesNeverEmptyDoNotPreventAssertNullSuggestion;

use PHPUnit\Framework\TestCase;

final class Item {}
enum Status { case Active; }

final class MyTestCase extends TestCase {
  /**
   * @template T of Item|null
   * @param T $template
   * @param (\Closure(): void)|null $closure
   */
  public function check(?Item $item, ?Status $status, ?\Closure $closure, mixed $template): void {
    self::assertEmpty($item); // error: UnspecificEmptyAssertion "Use assertNull() instead of assertEmpty()"
    self::assertEmpty($status); // error: UnspecificEmptyAssertion "Use assertNull() instead of assertEmpty()"
    self::assertEmpty($closure); // error: UnspecificEmptyAssertion "Use assertNull() instead of assertEmpty()"
    self::assertEmpty($template); // error: UnspecificEmptyAssertion "Use assertNull() instead of assertEmpty()"
  }

  public function branch(bool $flag): void {
    if ($flag) {
      $created = new Item();
    }

    // error: UnspecificEmptyAssertion "Use assertNull() instead of assertEmpty()"
    // error: PossiblyUndefinedVariable "Possibly undefined variable $created"
    self::assertEmpty($created);
  }
}
