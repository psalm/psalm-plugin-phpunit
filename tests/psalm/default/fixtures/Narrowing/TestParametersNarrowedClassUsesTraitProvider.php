<?php

// Test parameters are narrowed to the class that uses a trait provider

namespace Narrowing\TestParametersNarrowedClassUsesTraitProvider;

use PHPUnit\Framework\TestCase;

use function Psalm\Testing\assertType;

/** @psalm-immutable */
trait ProviderTrait {
  /**
   * @return iterable<int, array{self}>
   * @psalm-pure
   */
  public static function provide(): iterable {
    yield [new self()];
  }
}

/** @psalm-immutable */
final class Payload {
  use ProviderTrait;
}

final class MyTestCase extends TestCase {
  #[\PHPUnit\Framework\Attributes\DataProviderExternal(Payload::class, 'provide')]
  public function testSomething(mixed $payload): void {
    $this->assertTrue(true);
    assertType('Payload', $payload);
  }
}
