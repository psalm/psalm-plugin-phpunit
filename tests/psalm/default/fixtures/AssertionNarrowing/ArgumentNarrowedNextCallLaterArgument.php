<?php

// An argument is narrowed next to a call in a later argument

namespace AssertionNarrowing\ArgumentNarrowedNextCallLaterArgument;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

final class MyTestCase extends TestCase {
  /** @var list<'a'|'b'> */
  private array $letters = [];

  /**
   * @param list<int> $list
   */
  public function testCalls(string $letter, array $list, string $name): void {
    self::assertContains($letter, $this->all());
    self::assertCount(2, $list, \sprintf('%s', $name));
    assertType('\'a\'|\'b\'', $letter);
    assertType('list{int, int}', $list);
  }

  /**
   * @return list<'a'|'b'>
   * @psalm-mutation-free
   */
  private function all(): array {
    return $this->letters;
  }
}
