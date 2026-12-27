<?php

// Optional named entries for parameters filled by a positional entry are not checked

namespace NamedDatasets\OptionalNamedEntriesParametersFilledPositionalEntry;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MyTestCase extends TestCase {
  /**
   * @return iterable<int, array{0: int, a?: int}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    return [[1]];
  }

  #[DataProvider('provide')]
  public function testSomething(int $a): void {
    // error: UnspecificEmptyAssertion "Use assertNotSame(0, ...) instead of assertNotEmpty()"
    $this->assertNotEmpty($a);
  }
}
