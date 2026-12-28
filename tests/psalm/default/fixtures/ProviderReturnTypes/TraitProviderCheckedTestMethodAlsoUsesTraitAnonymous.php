<?php

// A trait provider is checked when a test method also uses the trait in an anonymous class

namespace ProviderReturnTypes\TraitProviderCheckedTestMethodAlsoUsesTraitAnonymous;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

trait Provides
{
  /** @psalm-pure */
  public static function provide(): array {
    return ['one' => ['x']];
  }
}

final class MyTestCase extends TestCase
{
  use Provides;

  // error: InvalidArgument "Argument 1 of ProviderReturnTypes\TraitProviderCheckedTestMethodAlsoUsesTraitAnonymous\MyTestCase::testSomething expects int, 'x' provided by ProviderReturnTypes\TraitProviderCheckedTestMethodAlsoUsesTraitAnonymous\Provides::provide():(array{one: list{'x'}})"
  #[DataProvider('provide')]
  public function testSomething(int $i): void {
    $this->assertSame(1, $i);
    new class {
      use Provides;
    };
  }
}
