<?php

// count() as the expected value does not suggest assertCount

namespace Assertions\CountExpectedValueDoesNotSuggestAssertCount;

use PHPUnit\Framework\TestCase;

final class MyTestCase extends TestCase {
  /** @param list<string> $templates */
  #[\PHPUnit\Framework\Attributes\TestWith([['a', 'b'], '<form><form>'])]
  public function testForms(array $templates, string $html): void {
    $this->assertSame(count($templates), substr_count($html, '<form'));
  }
}
