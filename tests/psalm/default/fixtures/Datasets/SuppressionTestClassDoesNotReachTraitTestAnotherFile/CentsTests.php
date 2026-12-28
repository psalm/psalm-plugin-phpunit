<?php

namespace Datasets\SuppressionTestClassDoesNotReachTraitTestAnotherFile;

use PHPUnit\Framework\Attributes\DataProvider;

trait CentsTests {
  /**
   * @return iterable<string, array{string}>
   * @psalm-pure
   */
  public static function provideCents(): iterable {
    yield 'one euro' => ['100'];
  }

  // error: InvalidArgument "Argument 1 of Datasets\SuppressionTestClassDoesNotReachTraitTestAnotherFile\MyTestCase::testCents expects int, string provided by Datasets\SuppressionTestClassDoesNotReachTraitTestAnotherFile\CentsTests::providecents():(iterable[pure]<string, list{string}>)"
  #[DataProvider('provideCents')]
  public function testCents(int $cents): void {
    $this->assertSame(100, $cents);
  }
}
