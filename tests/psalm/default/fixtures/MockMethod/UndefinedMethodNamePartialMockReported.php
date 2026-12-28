<?php

// An undefined method name of a partial mock is reported

namespace MockMethod\UndefinedMethodNamePartialMockReported;

use PHPUnit\Framework\TestCase;

/** @psalm-mutable */
interface Finds {
  /** @psalm-impure */
  public function find(): int;
}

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
  public function __construct() {}

  /** @psalm-pure */
  private function hidden(): int { return 1; }

  /** @psalm-pure */
  protected function guarded(): int { return 1; }

  /** @psalm-pure */
  final public function sealed(): int { return 1; }

  /** @psalm-pure */
  public static function make(): int { return 1; }
}

/** @psalm-mutable */
abstract class Finder implements Finds {}

/** @psalm-mutable */
final class Dynamic {
  /** @psalm-impure */
  public function __call(string $name, array $arguments): mixed { return null; }
}

/**
 * @psalm-mutable
 * @extends \Traversable<int, int>
 */
interface Numbers extends \Traversable {}

/** @psalm-mutable */
final class OwnBuilder {
  /**
   * @psalm-pure
   * @param list<string> $methods
   */
  public function onlyMethods(array $methods): self { return new self(); }

  /**
   * @psalm-pure
   * @param list<string> $methods
   */
  public function createPartialMock(string $class, array $methods): self { return new self(); }
}

final class MyTestCase extends TestCase {
  /**
   * @param class-string<Repo> $class
   * @param non-empty-string $name
   */
  public function testNames(string $class, string $name): void {
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\UndefinedMethodNamePartialMockReported\Repo::typo()"
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\UndefinedMethodNamePartialMockReported\Repo::magic()"
    $this->createPartialMock(Repo::class, ['typo', 'magic']);
    $this->createPartialMock(Repo::class, ['parentPrivate', 'hidden', 'guarded', 'sealed', 'make', '__construct', 'MAKE', '$value::get']);
    $this->createPartialMock(Finder::class, ['find']);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\UndefinedMethodNamePartialMockReported\Dynamic::anything()"
    $this->createPartialMock(Dynamic::class, ['anything']);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\UndefinedMethodNamePartialMockReported\Numbers::current()"
    $this->createPartialMock(Numbers::class, ['current']);
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\UndefinedMethodNamePartialMockReported\Repo::built()"
    $this->getMockBuilder(Repo::class)->disableOriginalConstructor()->onlyMethods(['sealed', 'built'])->getMock();
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\UndefinedMethodNamePartialMockReported\Repo::mixedIn()"
    $this->createPartialMock(Repo::class, [$name, 'mixedIn']);
    /** @psalm-suppress UndefinedMethod */
    $this->createPartialMock(Repo::class, ['suppressed']);

    // the builder or the class string may stand for a child class
    $builder = $this->getMockBuilder(Repo::class);
    $builder->onlyMethods(['childOnly']);
    $this->getMockBuilder($class)->onlyMethods(['childOnly']);
    $this->createPartialMock($class, ['childOnly']);

    (new OwnBuilder())->onlyMethods(['typo']);
    (new OwnBuilder())->createPartialMock(Repo::class, ['typo']);

    // the chain leaves the builder of Factory
    $this->getMockBuilder(Factory::class)->getMock()->builder()->onlyMethods(['childOnly']);
  }
}

/** @psalm-mutable */
interface Factory {
  /**
   * @psalm-impure
   * @return \PHPUnit\Framework\MockObject\MockBuilder<Finder>
   */
  public function builder(): \PHPUnit\Framework\MockObject\MockBuilder;
}

/** @psalm-require-extends TestCase */
trait BuildsRepo {
  private function buildRepo(): void {
    // error: UndefinedMethod "Trying to mock an undefined method MockMethod\UndefinedMethodNamePartialMockReported\Repo::inTrait()"
    $this->getMockBuilder(Repo::class)->disableOriginalConstructor()->onlyMethods(['inTrait']);
  }
}

final class TraitTest extends TestCase {
  use BuildsRepo;
}
