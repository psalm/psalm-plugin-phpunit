<?php

// An undefined method name of a configured mock or stub is reported

namespace MockMethod\UndefinedMethodNameConfiguredMockStubReported;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
class Base {
  /** @psalm-pure */
  private function parentPrivate(): int { return 1; }
}

/**
 * @psalm-mutable
 * @method int magic()
 */
final class Repo extends Base {
  /** @psalm-pure */
  final public function sealed(): int { return 1; }

  /** @psalm-pure */
  public static function make(): int { return 1; }
}

/**
 * @psalm-mutable
 * @extends \Traversable<int, int>
 */
interface Numbers extends \Traversable {}

final class MyTestCase extends TestCase {
  /** @param non-empty-string $name */
  public function testNames(string $name): void {
    $this->createConfiguredMock(Repo::class, [
      // error: UndefinedMethod "Trying to mock an undefined method MockMethod\UndefinedMethodNameConfiguredMockStubReported\Repo::typo()"
      'typo' => 1,
      // error: UndefinedMethod "Trying to mock an undefined method MockMethod\UndefinedMethodNameConfiguredMockStubReported\Repo::magic()"
      'magic' => 1,
      'parentPrivate' => 1,
      'SEALED' => 1,
      'make' => 1,
      '$value::get' => 1,
      $name => 1,
    ]);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\UndefinedMethodNameConfiguredMockStubReported\Numbers::nope()"
    $this->createConfiguredStub(Numbers::class, ['current' => 1, 'nope' => 1]);
    /** @psalm-suppress UndefinedMethod */
    self::createConfiguredStub(Repo::class, ['suppressed' => 1]);
  }
}
